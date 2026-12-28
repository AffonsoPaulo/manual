<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * Icons drawn inside the page, in the color of the text. The names are those of https://lucide.dev/icons.
 */
final class ManualIcon {
    /** Not in Lucide. From Simple Icons (https://simpleicons.org), in the public domain. */
    private const string X = '<path fill="currentColor" stroke="none" transform="translate(1.8 1.8) scale(.85)" d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"/>';

    /** @var array<string, string>|null */
    private static ?array $shapes = null;

    public static function exists(?string $name): bool {
        return $name !== null && isset(self::shapes()[$name]);
    }

    /**
     * @return list<string>
     */
    public static function names(): array {
        return array_map(strval(...), array_keys(self::shapes()));
    }

    /**
     * Safe to print without escaping. Empty when there is no icon with this name.
     */
    public static function svg(?string $name, string $class = 'manual-icon'): string {
        return self::exists($name) ? sprintf(
            '<svg class="%s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
            htmlspecialchars($class, ENT_QUOTES),
            self::shapes()[$name],
        ) : '';
    }

    /**
     * @return array<string, string>
     */
    private static function shapes(): array {
        return self::$shapes ??= ['brand-x' => self::X] + require dirname(__DIR__, 2) . '/resources/icons/lucide.php';
    }
}
