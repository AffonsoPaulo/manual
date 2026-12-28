<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ServeraCloud\Manual\Services\ManualPathResolver;

/**
 * Addresses of the pages, images and files. The path is encoded here because many Laravel versions
 * leave "#", "?" and "%" as they are, and none accepts "{id}" in the value of a parameter.
 */
final class ManualUrl {
    private const string PATH = 'manual-path';

    private const array READABLE = [
        '%2F' => '/', '%40' => '@', '%3A' => ':', '%3B' => ';', '%2C' => ',',
        '%3D' => '=', '%2B' => '+', '%21' => '!', '%2A' => '*', '%26' => '&',
    ];

    /**
     * Where the manual is. Only an empty text means the root, because there it answers for every unknown address.
     */
    public static function prefix(): string {
        return trim((string) (config('manual.route_prefix') ?? 'manual'), '/');
    }

    /**
     * An address copied with the prefix of the manual, such as "/manual/guide", without it.
     */
    public static function withoutPrefix(string $path): string {
        $prefix = '/' . self::prefix() . '/';

        return str_starts_with($path . '/', $prefix) ? substr($path, strlen($prefix) - 1) : $path;
    }

    public static function document(string $routePath, ?UrlGenerator $urls = null): string {
        return $routePath === ''
            ? ($urls ?? url())->route('manual.document')
            : self::generate('manual.document', $routePath, $urls);
    }

    public static function image(string $path, ?UrlGenerator $urls = null): string {
        return self::withLanguage(self::generate('manual.image', $path, $urls));
    }

    /**
     * A file to download.
     */
    public static function download(string $path, ?UrlGenerator $urls = null): string {
        return self::withLanguage(self::generate('manual.file', $path, $urls, 'file'));
    }

    /**
     * A file of the settings: "@image/logo.svg" from the images folder, a path inside public/ or a full address.
     */
    public static function file(string $path): string {
        return preg_match('~^@images?/+(.+)$~', $path, $matches) && Route::has('manual.image')
            ? self::image(app(ManualPathResolver::class)->imagesFolder() . '/' . $matches[1])
            : asset($path);
    }

    /**
     * Asks for the language of the page on the screen, which may not be the one of the reader.
     */
    public static function withLanguage(string $url): string {
        $language = ManualLanguages::current();

        return $language === null ? $url : $url . '?' . ManualLanguages::PARAMETER . '=' . rawurlencode($language);
    }

    private static function generate(string $route, string $path, ?UrlGenerator $urls, string $parameter = 'path'): string {
        // The last one, because the host or the prefix may have the same text.
        return Str::replaceLast(
            self::PATH,
            strtr(rawurlencode($path), self::READABLE),
            ($urls ?? url())->route($route, [$parameter => self::PATH]),
        );
    }
}
