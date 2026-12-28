<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Closure;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Throwable;

/**
 * Cache for plain values only: new Laravel applications refuse to unserialize objects.
 */
final class ManualCache {
    /**
     * Bump whenever the shape of a cached payload changes.
     */
    private const string FORMAT = '21';

    /** @var list<string>|null Keys to be remembered together, while there are more to come. */
    private ?array $pending = null;

    public function __construct(
        private readonly CacheFactory $cacheFactory,
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * A broken cache store never breaks the manual: the value is computed instead.
     */
    public function remember(string $key, Closure $callback): mixed {
        $ttl = $this->ttl();

        if (! $this->enabled()) {
            return $callback();
        }

        try {
            $cached = $this->store()->get($key);
        } catch (Throwable $exception) {
            $this->logFailure($exception, $key);

            return $callback();
        }

        if ($cached !== null) {
            return $cached;
        }

        // Runs outside the try blocks so its own exceptions are not mistaken for cache failures.
        $value = $callback();

        try {
            $this->store()->put($key, $value, $ttl);
            $this->pending === null ? $this->track([$key]) : $this->pending[] = $key;
        } catch (Throwable $exception) {
            $this->logFailure($exception, $key);
        }

        return $value;
    }

    /**
     * Remembers at once the keys that the callback saves. A manual with thousands of pages would rewrite the list as many times.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function together(Closure $callback): mixed {
        if ($this->pending !== null) {
            return $callback();
        }

        $this->pending = [];

        try {
            return $callback();
        } finally {
            $keys = $this->pending;
            $this->pending = null;

            try {
                $this->track($keys);
            } catch (Throwable $exception) {
                $this->logFailure($exception);
            }
        }
    }

    public function enabled(): bool {
        $ttl = $this->ttl();

        return $ttl === null || $ttl > 0;
    }

    public function key(string $prefix, string ...$parts): string {
        return 'manual:' . $prefix . ':' . sha1((string) json_encode([self::FORMAT, ...$parts], JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /**
     * @return list<string>
     */
    public function trackedKeys(): array {
        return array_keys($this->registry());
    }

    public function clear(): int {
        try {
            $store = $this->store();
            $keys = $this->trackedKeys();

            foreach ($keys as $key) {
                $store->forget($key);
            }

            $store->forget($this->registryKey());

            return count($keys);
        } catch (Throwable $exception) {
            $this->logFailure($exception);

            return 0;
        }
    }

    private function store(): CacheRepository {
        $store = $this->config->get('manual.cache_store');

        return $this->cacheFactory->store($store === null || $store === '' ? null : (string) $store);
    }

    private function ttl(): ?int {
        $ttl = $this->config->get('manual.cache_ttl', 3600);

        return $ttl === null ? null : (int) $ttl;
    }

    /**
     * Remembers the keys for "manual:clear", dropping the ones that already expired.
     *
     * @param  list<string>  $keys
     */
    private function track(array $keys): void {
        if ($keys === []) {
            return;
        }

        $this->exclusively(function () use ($keys): void {
            $now = time();
            $ttl = $this->ttl();
            $registry = array_filter(
                $this->registry(),
                fn(int|bool $expiresAt): bool => is_bool($expiresAt) || $expiresAt > $now,
            );

            $this->store()->forever($this->registryKey(), [...$registry, ...array_fill_keys($keys, $ttl === null ? true : $now + $ttl)]);
        });
    }

    /**
     * Two requests at the same time would each write a list without the key of the other.
     */
    private function exclusively(Closure $callback): void {
        $store = $this->store()->getStore();
        $lock = null;

        try {
            $lock = $store instanceof LockProvider ? $store->lock($this->registryKey() . ':lock', 5) : null;
            $lock?->block(2);
        } catch (Throwable) {
            $lock = null; // Better a list that may miss a key than a page that fails.
        }

        try {
            $callback();
        } finally {
            $lock?->release();
        }
    }

    /**
     * @return array<string, int|true>  Expiration timestamps, or true for keys that never expire.
     */
    private function registry(): array {
        return (array) $this->store()->get($this->registryKey(), []);
    }

    /**
     * The same for every release of an application, even when each one has its own folder.
     */
    private function registryKey(): string {
        return 'manual:registry:' . sha1((string) $this->config->get('app.key'));
    }

    private function logFailure(Throwable $exception, ?string $key = null): void {
        logger()->warning('Manual cache store unavailable, bypassing cache.', [
            'key' => $key,
            'error' => $exception->getMessage(),
        ]);
    }
}
