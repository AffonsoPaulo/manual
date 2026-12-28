<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * "theme.favicon": one image, or one for each place where the icon of a site appears.
 */
final class Favicon {
    /** Attributes of the <link> of each one. */
    private const array LINKS = [
        'ico' => ['rel' => 'icon', 'sizes' => '32x32'],
        'png' => ['rel' => 'icon', 'type' => 'image/png', 'sizes' => '32x32'],
        'svg' => ['rel' => 'icon', 'type' => 'image/svg+xml'],
        'apple-touch' => ['rel' => 'apple-touch-icon'],
    ];

    /** The ones of the home screen of a phone, which go in the manifest. */
    private const array INSTALLED = [
        'icon-192' => ['sizes' => '192x192', 'purpose' => 'any'],
        'icon-512' => ['sizes' => '512x512', 'purpose' => 'any'],
        'icon-mask' => ['sizes' => '512x512', 'purpose' => 'maskable'],
    ];

    /**
     * @return list<string>
     */
    public static function names(): array {
        return [...array_keys(self::LINKS), ...array_keys(self::INSTALLED)];
    }

    /**
     * @return list<array<string, string>>  Attributes of each <link>.
     */
    public static function links(): array {
        $written = config('manual.theme.favicon');

        if (is_string($written) && $written !== '') {
            return [['rel' => 'icon', 'href' => ManualUrl::file($written)]];
        }

        $links = [];

        foreach (self::LINKS as $name => $attributes) {
            if (($path = self::path($name)) !== null) {
                $links[] = [...$attributes, 'href' => ManualUrl::file($path)];
            }
        }

        // Without the credentials, a manual that asks for a login would answer with the page of the login.
        return self::installed() === [] ? $links : [...$links, ['rel' => 'manifest', 'href' => route('manual.manifest'), 'crossorigin' => 'use-credentials']];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function installed(): array {
        $icons = [];

        foreach (self::INSTALLED as $name => $attributes) {
            if (($path = self::path($name)) !== null) {
                $icons[] = ['src' => ManualUrl::file($path), ...$attributes];
            }
        }

        return $icons;
    }

    private static function path(string $name): ?string {
        $written = config('manual.theme.favicon');
        $path = is_array($written) ? $written[$name] ?? null : null;

        return is_string($path) && $path !== '' ? $path : null;
    }
}
