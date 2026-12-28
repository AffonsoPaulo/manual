<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use ServeraCloud\Manual\Data\ManualManifest;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;
use WeakMap;

/**
 * The "middleware" of sections and pages. On the page itself it runs as on any route. To leave out of the menu
 * and of the search what the reader cannot open, it also runs once per request without a page behind it.
 *
 * In doubt, access is denied.
 */
final class PageAccess {
    /** @var WeakMap<Request, array<string, bool>> */
    private WeakMap $answers;

    public function __construct(private readonly Container $container) {
        $this->answers = new WeakMap();
    }

    /**
     * @param  list<string>|false  $middleware  False when the rule could not be read.
     * @param  Closure(): SymfonyResponse  $page
     */
    public function run(Request $request, array|false $middleware, Closure $page): SymfonyResponse {
        if ($middleware === false) {
            abort(403);
        }

        $pending = $this->pending($request, $middleware);

        return $pending === [] ? $page() : Router::toResponse(
            $request,
            (new Pipeline($this->container))->send($request)->through($pending)->then(fn(): SymfonyResponse => $page()),
        );
    }

    /**
     * Pages that the reader of the current request cannot open.
     *
     * @return array<string, true>  By relative path.
     */
    public function denied(ManualManifest $manifest): array {
        $denied = [];

        foreach ($manifest->rules === [] ? [] : [...$manifest->documents, ...$manifest->others->documents ?? []] as $document) {
            if (! $this->allows($manifest->middlewareOf($document->relativePath))) {
                $denied[$document->relativePath] = true;
            }
        }

        return $denied;
    }

    /**
     * @param  list<string>|false  $middleware
     */
    private function allows(array|false $middleware): bool {
        if ($middleware === false || $middleware === []) {
            return $middleware !== false;
        }

        $request = $this->container->make('request');
        $key = implode("\n", $middleware);
        $answers = $this->answers[$request] ?? [];
        $answers[$key] ??= $this->passes($request, $middleware);
        $this->answers[$request] = $answers;

        return $answers[$key];
    }

    /**
     * @param  list<string>  $middleware
     */
    private function passes(Request $request, array $middleware): bool {
        $restore = $this->remember($request);
        $reached = false;
        $is = fn(mixed $name, string $class): bool => is_string($name) && is_a(explode(':', $name, 2)[0], $class, allow_string: true);

        try {
            // Counting an attempt for each page of the menu would lock the reader out.
            $pending = array_filter($this->pending($request, $middleware), fn(mixed $name): bool => ! $is($name, ThrottleRequests::class));

            // A signature opens the page it was made for, and says nothing about the others.
            if (array_filter($pending, fn(mixed $name): bool => $is($name, ValidateSignature::class)) !== []) {
                return false;
            }

            $response = (new Pipeline($this->container))->send(clone $request)->through($pending)->then(function () use (&$reached): Response {
                $reached = true;

                return new Response();
            });

            return $reached && $response instanceof SymfonyResponse && $response->isSuccessful();
        } catch (Throwable $exception) {
            report($exception); // Laravel does not log a denied access, only what is really wrong.

            return false;
        } finally {
            $restore();
        }
    }

    /**
     * Without what the route of the manual has already run.
     *
     * @param  list<string>  $middleware
     * @return list<Closure|string>
     */
    private function pending(Request $request, array $middleware): array {
        $router = $this->container->make(Router::class);
        $route = $request->route();
        $done = $route instanceof Route ? $router->gatherRouteMiddleware($route) : [];

        $pending = array_values($router->resolveMiddleware($middleware));

        // Only up to the first new one, which may change the user that the ones after it look at.
        while ($pending !== [] && in_array($pending[0], $done, strict: true)) {
            array_shift($pending);
        }

        return $pending;
    }

    /**
     * A middleware may choose a guard, store the address to return to after the login or leave a message for the
     * next page. None of that can remain when nobody tried to open the page.
     *
     * @return Closure(): void
     */
    private function remember(Request $request): Closure {
        $config = $this->container->make('config');
        $guard = $config->get('auth.defaults.guard');
        $locale = $this->container->make('translator')->getLocale();
        $session = $request->hasSession() ? $request->session() : null;
        $id = $session?->getId();
        $attributes = $session?->all() ?? [];

        return function () use ($config, $guard, $locale, $session, $id, $attributes): void {
            if ($config->get('auth.defaults.guard') !== $guard && $this->container->bound('auth')) {
                $this->container->make('auth')->shouldUse($guard);
            }

            if ($this->container->make('translator')->getLocale() !== $locale) {
                app()->setLocale($locale);
            }

            if (! $session instanceof Session || $session->getId() !== $id) {
                return;
            }

            $session->forget(array_map(strval(...), array_keys(array_diff_key($session->all(), $attributes))));

            // What was removed on purpose, as when a session ends, stays that way.
            foreach (array_intersect_key($attributes, $session->all()) as $name => $value) {
                $session->put((string) $name, $value);
            }
        };
    }
}
