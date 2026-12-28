<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * Bundled styles and scripts. They are served by the package itself, so publishing them is
 * only needed to customize a file or to let the web server deliver it.
 */
final class ManualAssets {
    public const string FILE_PATTERN = '[a-z0-9\-]+\.(?:css|js)|fonts/[a-z0-9\-]+\.woff2';

    public const string TOKEN_PATTERN = '/^[a-z][a-z0-9\-]*$/D';

    public const array THEME_MODES = ['auto', 'light', 'dark'];

    public static function path(string $file): string {
        return dirname(__DIR__, 2) . '/resources/dist/' . $file;
    }

    public static function url(string $file): string {
        $published = public_path('vendor/manual/' . $file);

        return is_file($published)
            ? asset('vendor/manual/' . $file) . '?v=' . filemtime($published)
            : route('manual.asset', ['file' => $file, 'v' => filemtime(self::path($file))]);
    }

    /**
     * Extra files from the "manual.assets.css" and "manual.assets.js" settings.
     *
     * @return list<string>
     */
    public static function custom(string $type): array {
        return array_values(array_map(
            fn(mixed $path): string => asset((string) $path),
            (array) config('manual.assets.' . $type, []),
        ));
    }

    /**
     * CSS custom properties from "manual.theme.tokens". A pair holds the light and dark values.
     */
    public static function tokens(): string {
        $css = '';

        foreach ((array) config('manual.theme.tokens', []) as $name => $value) {
            $values = array_map(
                fn(mixed $part): string => trim((string) preg_replace('/[;{}<>]/', '', (string) $part)),
                array_values((array) $value),
            );

            if ($values !== [] && preg_match(self::TOKEN_PATTERN, (string) $name)) {
                $css .= sprintf('--%s:%s;', $name, isset($values[1]) ? "light-dark({$values[0]},{$values[1]})" : $values[0]);
            }
        }

        return $css === '' ? '' : ':root{' . $css . '}';
    }

    public static function themeMode(): string {
        $mode = (string) config('manual.theme.mode', 'auto');

        return in_array($mode, self::THEME_MODES, strict: true) ? $mode : 'auto';
    }

    public static function themeToggle(): bool {
        return (bool) config('manual.theme.toggle', true);
    }
}
