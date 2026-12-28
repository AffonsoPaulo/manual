<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

/**
 * Interface texts of the manual, in the language of the application or of "manual.locale". Texts missing from a
 * translation appear in English.
 */
final class ManualText {
    private const string FALLBACK = 'en';

    /** Bundled translations that have no plain version of the language. */
    private const array VARIANTS = ['pt' => 'pt_BR'];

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
            self::get(...),
            ['callout_note', 'callout_tip', 'callout_important', 'callout_warning', 'callout_caution', 'continue', 'code_text', 'decimal_separator', 'details', 'file', 'new_tab', 'file_download', 'file_open', 'restricted_page', 'video', 'video_subtitles'],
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

    /**
     * The language of the pages, the configured one, or the one of the application. Without a translation for that very name,
     * another variant of the same language is used: "pt-BR", "pt" and "pt_PT" lead to "pt_BR".
     */
    public static function locale(): string {
        $locale = ManualLanguages::current() ?? ((string) config('manual.locale') ?: app()->getLocale());
        $canonical = ManualLanguages::canonical($locale);
        $language = explode('_', $canonical)[0];

        foreach ([$locale, $canonical, $language, self::VARIANTS[$language] ?? $language] as $candidate) {
            if (app('translator')->hasForLocale('manual::ui', $candidate)) {
                return $candidate;
            }
        }

        return $locale;
    }

    /**
     * What the current language calls itself, or null when it has no translation.
     */
    public static function languageName(): ?string {
        return app('translator')->hasForLocale('manual::ui.language_name', self::locale()) ? self::get('language_name') : null;
    }

    public static function htmlLang(): string {
        return str_replace('_', '-', self::locale());
    }

    private static function localeWith(string $key): string {
        return app('translator')->hasForLocale('manual::ui.' . $key, self::locale()) ? self::locale() : self::FALLBACK;
    }
}
