<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Addresses of the pages and images. The path is encoded here because many Laravel versions
 * leave "#", "?" and "%" as they are, and none accepts "{id}" in the value of a parameter.
 */
final class ManualUrl {
    private const string PATH = 'manual-path';

    private const array READABLE = [
        '%2F' => '/', '%40' => '@', '%3A' => ':', '%3B' => ';', '%2C' => ',',
        '%3D' => '=', '%2B' => '+', '%21' => '!', '%2A' => '*', '%26' => '&',
    ];

    public static function document(string $routePath, ?UrlGenerator $urls = null): string {
        return $routePath === ''
            ? ($urls ?? url())->route('manual.document')
            : self::generate('manual.document', $routePath, $urls);
    }

    public static function image(string $path, ?UrlGenerator $urls = null): string {
        return self::withLanguage(self::generate('manual.image', $path, $urls));
    }

    /**
     * Asks for the language of the page on the screen, which may not be the one of the reader.
     */
    public static function withLanguage(string $url): string {
        $language = ManualLanguages::current();

        return $language === null ? $url : $url . '?' . ManualLanguages::PARAMETER . '=' . rawurlencode($language);
    }

    private static function generate(string $route, string $path, ?UrlGenerator $urls): string {
        // The last one, because the host or the prefix may have the same text.
        return Str::replaceLast(
            self::PATH,
            strtr(rawurlencode($path), self::READABLE),
            ($urls ?? url())->route($route, ['path' => self::PATH]),
        );
    }
}
