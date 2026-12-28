<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

/**
 * The "color" of a section: a name, a CSS color or a pair with the light and dark ones.
 *
 * A pair is used as it is. A single color becomes lighter or darker in each theme until text
 * written with it can be read. Only values that match a known format reach the page.
 */
final class SectionColor {
    private const array NAMED = [
        'violet' => ['#6a45d1', '#b5a1ff'],
        'teal' => ['#0b6e72', '#5ccfd0'],
        'pink' => ['#b02a77', '#f59ac8'],
        'orange' => ['#ad430c', '#ffab7a'],
        'green' => ['#1b7040', '#7dd69b'],
        'slate' => ['#4a5a85', '#a9b8de'],
    ];

    /** WCAG asks for 4.5. The rest is a margin for rounding. */
    private const float CONTRAST = 4.55;

    /** What is behind the text in each theme: the page, then the menu and the cards. */
    private const array BACKGROUNDS = [
        [[255, 255, 255], [245, 246, 250]],
        [[18, 19, 23], [30, 32, 39]],
    ];

    private const string NUMBER = '([+-]?(?:\d+(?:\.\d+)?|\.\d+))';

    /**
     * @return array{string, string}|null  The light and dark colors, safe to print in CSS.
     */
    public static function resolve(mixed $value): ?array {
        $named = is_string($value) ? (self::named()[trim($value)] ?? null) : null;

        return self::pair($named ?? $value);
    }

    /**
     * Name of the class that carries a color, declared in the head of the page. A style in each element
     * would need "unsafe-inline" in the Content-Security-Policy.
     *
     * @param  array{string, string}|null  $color
     */
    public static function cssClass(?array $color): string {
        return $color === null ? '' : 'manual-color-' . substr(sha1(implode('|', $color)), 0, 8);
    }

    /**
     * @param  iterable<array{string, string}|null>  $colors
     */
    public static function css(iterable $colors): string {
        $rules = [];

        foreach ($colors as $color) {
            if ($color !== null) {
                $rules[self::cssClass($color)] = sprintf('.%s{--accent:light-dark(%s,%s)}', self::cssClass($color), ...$color);
            }
        }

        return implode('', $rules);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function named(): array {
        return [...self::NAMED, ...array_filter((array) config('manual.theme.colors', []), fn(mixed $color): bool => self::pair($color) !== null)];
    }

    /**
     * @return array{string, string}|null
     */
    private static function pair(mixed $value): ?array {
        if (is_array($value)) {
            $colors = array_map(fn(mixed $color): string => is_string($color) ? trim($color) : '', array_values($value));

            return count($colors) === 2 && self::rgb($colors[0]) !== null && self::rgb($colors[1]) !== null
                ? [$colors[0], $colors[1]]
                : null;
        }

        // The spaces kept by the parser mark a color without quotes.
        $rgb = is_string($value) ? self::rgb($value) : null;

        return $rgb === null ? null : [self::readable($rgb, 0), self::readable($rgb, 1)];
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private static function readable(array $rgb, int $theme): string {
        [$lightness, $a, $b] = self::toOklab($rgb);

        for ($step = 0; $step < 120 && self::lowestContrast($rgb, $theme) < self::CONTRAST; $step++) {
            $lightness += $theme === 0 ? -0.01 : 0.01;
            $rgb = self::fromOklab($lightness, $a, $b);
        }

        return vsprintf('#%02x%02x%02x', $rgb);
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    public static function lowestContrast(array $rgb, int $theme): float {
        $backgrounds = self::BACKGROUNDS[$theme];
        // The active item of the menu mixes the page with a little of the color itself.
        $backgrounds[] = array_map(fn(int $page, int $color): float => $page * 0.91 + $color * 0.09, $backgrounds[0], $rgb);
        $text = self::luminance($rgb);

        return min(array_map(function (array $background) use ($text): float {
            $behind = self::luminance($background);

            return (max($text, $behind) + 0.05) / (min($text, $behind) + 0.05);
        }, $backgrounds));
    }

    /**
     * @return array{int, int, int}|null
     */
    public static function rgb(string $color): ?array {
        if (preg_match('/^#(?:[\da-f]{3}|[\da-f]{6})$/iD', $color)) {
            $hex = strlen($color) === 4 ? preg_replace('/[\da-f]/i', '$0$0', $color) : $color;

            return [(int) hexdec(substr((string) $hex, 1, 2)), (int) hexdec(substr((string) $hex, 3, 2)), (int) hexdec(substr((string) $hex, 5, 2))];
        }

        $n = self::NUMBER;

        // All numbers or all percentages, separated by commas or by spaces.
        if (preg_match("/^rgb\( ?{$n}(%?)([, ]){$n}\\2\\3{$n}\\2 ?\)$/iD", self::evenSpaces($color), $matches)) {
            return self::channels(array_map(
                fn(string $part): float => $matches[2] === '%' ? (float) $part * 255 / 100 : (float) $part,
                [$matches[1], $matches[4], $matches[5]],
            ));
        }

        if (preg_match("/^hsl\(\s*{$n}(deg|grad|rad|turn)?(?:\s*,\s*{$n}%\s*,\s*{$n}%|\s+{$n}%?\s+{$n}%?)\s*\)$/iD", $color, $matches, PREG_UNMATCHED_AS_NULL)) {
            return self::fromHsl(
                self::degrees($matches[1], $matches[2]),
                min(100, max(0, (float) ($matches[3] ?? $matches[5]))) / 100,
                min(100, max(0, (float) ($matches[4] ?? $matches[6]))) / 100,
            );
        }

        if (preg_match("/^oklch\(\s*{$n}(%?)\s+{$n}(%?)\s+{$n}(deg|grad|rad|turn)?\s*\)$/iD", $color, $matches, PREG_UNMATCHED_AS_NULL)) {
            $lightness = min(1, max(0, (float) $matches[1] / ($matches[2] === '%' ? 100 : 1)));
            $chroma = max(0, (float) $matches[3] * ($matches[4] === '%' ? 0.004 : 1));
            $hue = deg2rad(self::degrees($matches[5], $matches[6]));

            return self::fromOklab($lightness, $chroma * cos($hue), $chroma * sin($hue));
        }

        return null;
    }

    /**
     * One way to write each separator, so the expression can ask for the same one twice.
     */
    private static function evenSpaces(string $color): string {
        return (string) preg_replace(['/\s*,\s*/', '/\s+/'], [',', ' '], $color);
    }

    private static function degrees(?string $value, ?string $unit): float {
        return (float) $value * match (strtolower((string) $unit)) {
            'turn' => 360,
            'grad' => 0.9,
            'rad' => 180 / M_PI,
            default => 1,
        };
    }

    /**
     * @return array{int, int, int}
     */
    private static function fromHsl(float $hue, float $saturation, float $lightness): array {
        $hue = fmod(fmod($hue, 360) + 360, 360);
        $channel = function (int $offset) use ($hue, $saturation, $lightness): float {
            $k = fmod($offset + $hue / 30, 12);

            return 255 * ($lightness - $saturation * min($lightness, 1 - $lightness) * max(-1, min($k - 3, 9 - $k, 1)));
        };

        return self::channels([$channel(0), $channel(8), $channel(4)]);
    }

    /**
     * @param  array<int, float>  $values
     * @return array{int, int, int}
     */
    private static function channels(array $values): array {
        [$red, $green, $blue] = array_map(fn(float $value): int => (int) round(min(255, max(0, $value))), $values);

        return [$red, $green, $blue];
    }

    private static function linear(float $value): float {
        $value /= 255;

        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

    /**
     * @param  array<int, int|float>  $rgb
     */
    private static function luminance(array $rgb): float {
        [$red, $green, $blue] = array_map(self::linear(...), $rgb);

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /**
     * Oklab changes the lightness and keeps the hue. Formulas from https://bottosson.github.io/posts/oklab.
     *
     * @param  array{int, int, int}  $rgb
     * @return array{float, float, float}
     */
    private static function toOklab(array $rgb): array {
        [$red, $green, $blue] = array_map(self::linear(...), $rgb);
        $l = (0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue) ** (1 / 3);
        $m = (0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue) ** (1 / 3);
        $s = (0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue) ** (1 / 3);

        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }

    /**
     * @return array{int, int, int}
     */
    private static function fromOklab(float $lightness, float $a, float $b): array {
        $l = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return self::channels(array_map(
            fn(float $value): float => 255 * ($value <= 0.0031308 ? 12.92 * $value : 1.055 * $value ** (1 / 2.4) - 0.055),
            [
                4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
                -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
                -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
            ],
        ));
    }
}
