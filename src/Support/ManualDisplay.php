<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

/**
 * Settings of how the manual is arranged on the screen, always with a value the styles know.
 */
final class ManualDisplay {
    /** Accepted values of each setting. The first one is the default. */
    public const array OPTIONS = [
        'header' => ['split', 'bar'],
        'layout' => ['wide', 'centered'],
        'social_position' => ['end', 'search'],
        'code_overflow' => ['scroll', 'wrap', 'wide'],
        'table_overflow' => ['scroll', 'wide'],
    ];

    /** Of the video player, besides play and the line of time. */
    public const array VIDEO_CONTROLS = ['skip', 'volume', 'subtitles', 'speed', 'download', 'pip', 'fullscreen'];

    /** Network => name and icon. */
    public const array NETWORKS = [
        'github' => ['GitHub', 'github'],
        'linkedin' => ['LinkedIn', 'linkedin'],
        'instagram' => ['Instagram', 'instagram'],
        'x' => ['X', 'brand-x'],
        'youtube' => ['YouTube', 'youtube'],
        'facebook' => ['Facebook', 'facebook'],
    ];

    public static function header(): string {
        return self::option('header');
    }

    /**
     * @return list<string>
     */
    public static function videoControls(): array {
        return array_values(array_intersect(self::VIDEO_CONTROLS, (array) config('manual.video_controls', self::VIDEO_CONTROLS)));
    }

    /**
     * What the styles read from the <html> element.
     *
     * @return array<string, string>
     */
    public static function attributes(): array {
        return array_filter([
            'data-header' => self::header(),
            'data-width' => self::option('layout'),
            'data-code' => self::option('code_overflow'),
            'data-table' => self::option('table_overflow'),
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
        return self::header() === 'split' ? self::option('social_position') : 'end';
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
     * @param  key-of<self::OPTIONS>  $key
     */
    private static function option(string $key): string {
        $value = config('manual.' . $key);

        return in_array($value, self::OPTIONS[$key], strict: true) ? $value : self::OPTIONS[$key][0];
    }
}
