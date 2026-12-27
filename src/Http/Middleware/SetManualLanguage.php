<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Support\ManualUrl;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the manual in the language chosen in its switcher. Only names from the configuration are accepted.
 */
final class SetManualLanguage {
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response {
        $asked = ManualLanguages::find($request->query(ManualLanguages::PARAMETER));
        $switcher = ManualLanguages::switcher();

        if ($request->routeIs('manual.document')) {
            $path = trim((string) $request->route('path'), '/');

            if ($switcher && $asked !== null && $this->belongsToManual($path)) {
                return $this->switchTo($asked, $path);
            }

            $asked = null;
        }

        // Pages ask for their search and images in the language they are shown in, which is not
        // the one of the reader when the page has no translation.
        $language = $asked ?? ($switcher ? ManualLanguages::find($request->cookie(ManualLanguages::PARAMETER)) : null);

        return ManualLanguages::using($language, fn(): Response => $next($request));
    }

    /**
     * Without a prefix the manual receives every unknown address, and those get the 404 page of the application.
     */
    private function belongsToManual(string $path): bool {
        if ($path === '' || trim((string) config('manual.route_prefix', 'manual'), '/') !== '') {
            return true;
        }

        foreach (ManualLanguages::all() as $language) {
            if (ManualLanguages::using($language, fn(): bool => app(ManualRepository::class)->has($path))) {
                return true;
            }
        }

        return false;
    }

    private function switchTo(string $language, string $path): Response {
        // On a page without a translation nothing would seem to change, so the manual opens at the start.
        $translated = ManualLanguages::using($language, fn(): bool => app(ManualRepository::class)->has($path));

        // Not queued: "manual.middleware" may not have what sends queued cookies.
        return redirect()
            ->to(ManualUrl::document($translated ? $path : ''))
            ->withCookie(cookie()->forever(ManualLanguages::PARAMETER, $language));
    }
}
