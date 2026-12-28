<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * Settings of how the manual is arranged on the screen, always with a value the styles know.
 */
final class ManualDisplay {
    /** Network => name and icon. */
    private const array NETWORKS = [
        'github' => ['GitHub', 'github'],
        'linkedin' => ['LinkedIn', 'linkedin'],
        'instagram' => ['Instagram', 'instagram'],
        'x' => ['X', 'brand-x'],
        'youtube' => ['YouTube', 'youtube'],
        'facebook' => ['Facebook', 'facebook'],
    ];

    public static function header(): string {
        return self::option('header', ['split', 'bar']);
    }

    /**
     * What the styles read from the <html> element.
     *
     * @return array<string, string>
     */
    public static function attributes(): array {
        return array_filter([
            'data-header' => self::header(),
            'data-width' => self::option('layout', ['wide', 'centered']),
            'data-code' => self::option('code_overflow', ['scroll', 'wrap', 'wide']),
            'data-table' => self::option('table_overflow', ['scroll', 'wide']),
            'data-animations' => (bool) config('manual.animations', true) ? '' : 'off',
            'data-theme' => ManualAssets::themeMode() === 'auto' ? '' : ManualAssets::themeMode(),
        ]);
    }

    /**
     * @return list<array{label: string, url: string, icon: string, class: string}>
     */
    public static function social(): array {
        $items = [];

        foreach ((array) config('manual.social', []) as $network => $item) {
            if (is_array($item)) {
                if (isset($item['label'], $item['url'])) {
                    $items[] = [
                        'label' => (string) $item['label'],
                        'url' => (string) $item['url'],
                        'icon' => isset($item['icon']) ? '' : ManualIcon::svg('link'),
                        'class' => isset($item['icon']) ? 'manual-social-image ' . self::imageClass($network) : '',
                    ];
                }
            } elseif (isset(self::NETWORKS[$network]) && filled($item)) {
                [$label, $icon] = self::NETWORKS[$network];
                $items[] = ['label' => $label, 'url' => (string) $item, 'icon' => ManualIcon::svg($icon), 'class' => ''];
            }
        }

        return $items;
    }

    public static function socialPosition(): string {
        return self::header() === 'split' ? self::option('social_position', ['end', 'search']) : 'end';
    }

    /**
     * An icon of the application becomes a mask, so it has the color of the others in both themes.
     */
    public static function socialCss(): string {
        $css = '';

        foreach ((array) config('manual.social', []) as $network => $item) {
            if (is_array($item) && isset($item['icon'])) {
                $url = strtr(ManualUrl::file((string) $item['icon']), ['"' => '%22', '\\' => '%5C', '<' => '%3C', '>' => '%3E', "\n" => '']);
                $css .= sprintf('.%s:before{-webkit-mask-image:url("%s");mask-image:url("%s")}', self::imageClass($network), $url, $url);
            }
        }

        return $css;
    }

    private static function imageClass(int|string $network): string {
        return 'manual-social-image-' . (preg_match('/^[\w-]+$/', (string) $network) ? $network : dechex(crc32((string) $network)));
    }

    /**
     * @param  non-empty-list<string>  $accepted  The first one is the default.
     */
    private static function option(string $key, array $accepted): string {
        $value = config('manual.' . $key);

        return in_array($value, $accepted, strict: true) ? $value : $accepted[0];
    }
}
