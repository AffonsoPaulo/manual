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

        try {
            // Counting an attempt for each page of the menu would lock the reader out.
            $pending = array_filter($this->pending($request, $middleware), fn(mixed $name): bool => ! is_string($name)
                || ! is_a(explode(':', $name, 2)[0], ThrottleRequests::class, allow_string: true));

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

        return array_values(array_filter(
            $router->resolveMiddleware($middleware),
            fn(mixed $name): bool => ! in_array($name, $done, strict: true),
        ));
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

            // A session that was ended on purpose stays that way.
            if ($session instanceof Session && $session->getId() === $id && array_diff_key($attributes, $session->all()) === []) {
                $session->forget(array_map(strval(...), array_keys(array_diff_key($session->all(), $attributes))));

                foreach ($attributes as $name => $value) {
                    $session->put((string) $name, $value);
                }
            }
        };
    }
}
