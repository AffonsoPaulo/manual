<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use ServeraCloud\Manual\Support\ManualUrl;

/**
 * Keeps cached content independent of the host that produced it.
 *
 * URLs are generated against a placeholder host and port before being cached and expanded to the
 * current origin when read, so an unknown Host header can never create new cache entries
 * and the cache warmed by "manual:build" is valid for every host.
 */
final class PortableUrls {
    private const string PLACEHOLDER_HOST = 'manual-origin.invalid';

    /** Laravel appends the port of the request to routes bound to a domain. */
    private const string PLACEHOLDER_PORT = ':64739';

    public function __construct(
        private readonly UrlGenerator $urlGenerator,
    ) {
    }

    public function generator(): UrlGenerator {
        $generator = clone $this->urlGenerator;

        $request = Request::create($this->urlGenerator->formatScheme() . self::PLACEHOLDER_HOST);
        $request->headers->set('HOST', self::PLACEHOLDER_HOST . self::PLACEHOLDER_PORT);

        // Also drops the root, scheme and route generator memoized for the real origin.
        $generator->setRequest($request);
        $generator->useOrigin('http://' . self::PLACEHOLDER_HOST);

        return $generator;
    }

    /**
     * For the screens of the application, which are not in the domain of the manual.
     */
    public function applicationGenerator(): UrlGenerator {
        $origin = ManualUrl::application('');
        $generator = clone $this->urlGenerator;
        $generator->setRequest(Request::create($origin));
        $generator->useOrigin(rtrim($origin, '/'));

        return $generator;
    }

    public function expand(string $content): string {
        if (! str_contains($content, self::PLACEHOLDER_HOST) && ! str_contains($content, self::PLACEHOLDER_PORT)) {
            return $content;
        }

        $request = $this->urlGenerator->getRequest();
        $port = (int) $request->getPort();
        $root = rtrim($this->urlGenerator->formatRoot($this->urlGenerator->formatScheme()), '/');
        // The content is ready HTML, and a proxy may pass on any prefix sent by the visitor.
        $root = strtr($root, ['"' => '%22', "'" => '%27', '<' => '%3C', '>' => '%3E']);

        // Only the host is replaced: URL::formatHostUsing() may have put a subdomain before it.
        $content = str_replace(
            self::PLACEHOLDER_HOST,
            (string) preg_replace('~^[a-z][a-z0-9+\-.]*://~i', '', $root),
            $content,
        );

        // Only in addresses: the text of a page may mention the same number.
        return preg_replace(
            '~(://[^/?#\s"\'<>]+)' . self::PLACEHOLDER_PORT . '(?!\d)~',
            '$1' . ($port === ($request->isSecure() ? 443 : 80) ? '' : ':' . $port),
            $content,
        ) ?? $content;
    }

    /**
     * What still influences the cached URLs: the scheme and the changes of URL::formatPathUsing()
     * and URL::formatHostUsing(), which may depend on the route.
     *
     * @param  array<string, Route>  $routes
     * @return list<string>
     */
    public function fingerprint(array $routes): array {
        $urls = $this->generator();
        $root = 'http://' . self::PLACEHOLDER_HOST;

        return [
            $this->urlGenerator->formatScheme(),
            $urls->to('/'),
            ManualUrl::domain() === null ? '' : ManualUrl::application(''),
            ...array_values(array_map(fn(Route $route): string => $urls->format($root, '/' . $route->uri(), $route), $routes)),
        ];
    }
}
