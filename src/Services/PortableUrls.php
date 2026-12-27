<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;

/**
 * Keeps cached content independent of the host that produced it.
 *
 * URLs are generated against a placeholder host before being cached and expanded to the
 * current origin when read, so an unknown Host header can never create new cache entries
 * and the cache warmed by "manual:build" is valid for every host.
 */
final class PortableUrls {
    private const string PLACEHOLDER_HOST = 'manual-origin.invalid';

    public function __construct(
        private readonly Router $router,
        private readonly UrlGenerator $urlGenerator,
    ) {
    }

    public function generator(): UrlGenerator {
        $generator = clone $this->urlGenerator;

        // Drops the root, scheme and route generator memoized for the real origin.
        $generator->setRequest($this->urlGenerator->getRequest());
        $generator->useOrigin('http://' . self::PLACEHOLDER_HOST);

        return $generator;
    }

    public function expand(string $content): string {
        if (! str_contains($content, self::PLACEHOLDER_HOST)) {
            return $content;
        }

        $root = rtrim($this->urlGenerator->to('/'), '/');

        return str_replace(
            '//' . self::PLACEHOLDER_HOST,
            (string) preg_replace('/^[a-z][a-z0-9+\-.]*:/i', '', $root),
            $content,
        );
    }

    /**
     * The parts of the current origin that still influence generated URLs.
     *
     * @return array{scheme: string, port: int|string|null}
     */
    public function originFingerprint(): array {
        $request = $this->urlGenerator->getRequest();
        $usesDomains = false;

        foreach ($this->router->getRoutes()->getRoutesByName() as $route) {
            if ($route->getDomain() !== null) {
                $usesDomains = true;

                break;
            }
        }

        return [
            'scheme' => $this->urlGenerator->formatScheme(),
            // Laravel appends the request port to routes bound to a domain.
            'port' => $usesDomains ? $request->getPort() : null,
        ];
    }
}
