<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * Interface texts of the manual, in the language set by "manual.locale".
 */
final class ManualText {
    /**
     * @param  array<string, string>  $replace
     */
    public static function get(string $key, array $replace = []): string {
        return (string) trans('manual::ui.' . $key, $replace, self::locale());
    }

    public static function choice(string $key, int $count): string {
        return trans_choice('manual::ui.' . $key, $count, [], self::locale());
    }

    /**
     * Texts used by the bundled script.
     *
     * @return array<string, string>
     */
    public static function forScript(): array {
        return (array) trans('manual::ui.script', [], self::locale());
    }

    public static function locale(): string {
        $locale = (string) config('manual.locale', 'pt_BR');

        return $locale === '' ? app()->getLocale() : $locale;
    }

    public static function htmlLang(): string {
        return str_replace('_', '-', self::locale());
    }
}
