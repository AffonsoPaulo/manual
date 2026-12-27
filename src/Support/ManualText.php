<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * Interface texts of the manual, in the language set by "manual.locale". Texts missing from a
 * translation appear in English.
 */
final class ManualText {
    private const string FALLBACK = 'en';

    /**
     * @param  array<string, string>  $replace
     */
    public static function get(string $key, array $replace = []): string {
        return (string) trans('manual::ui.' . $key, $replace, self::localeWith($key));
    }

    public static function choice(string $key, int $count): string {
        return trans_choice('manual::ui.' . $key, $count, [], self::localeWith($key));
    }

    /**
     * Texts that become part of the rendered content, and so of the cached pages.
     *
     * @return list<string>
     */
    public static function inContent(): array {
        return array_map(
            fn(string $type): string => self::get('callout_' . $type),
            ['note', 'tip', 'important', 'warning', 'caution'],
        );
    }

    /**
     * Texts used by the bundled script.
     *
     * @return array<string, string>
     */
    public static function forScript(): array {
        $keys = array_keys((array) trans('manual::ui.script', [], self::FALLBACK));

        return array_combine($keys, array_map(fn(string $key): string => self::get('script.' . $key), $keys));
    }

    public static function locale(): string {
        $locale = (string) config('manual.locale', 'pt_BR');

        $locale = $locale === '' ? app()->getLocale() : $locale;
        $underscored = str_replace('-', '_', $locale);

        // "pt-BR" is the web form of "pt_BR", unless a translation uses that very name.
        return app('translator')->hasForLocale('manual::ui', $locale) || ! app('translator')->hasForLocale('manual::ui', $underscored)
            ? $locale
            : $underscored;
    }

    public static function htmlLang(): string {
        return str_replace('_', '-', self::locale());
    }

    private static function localeWith(string $key): string {
        return app('translator')->hasForLocale('manual::ui.' . $key, self::locale()) ? self::locale() : self::FALLBACK;
    }
}
