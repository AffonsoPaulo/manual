<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Closure;

/**
 * Languages of the pages, each one in the folder with its name inside "manual.source_path".
 * Without "manual.languages" the pages have a single language and no folder of their own.
 */
final class ManualLanguages {
    /** Name of the cookie with the choice of the reader and of the query parameter that changes it. */
    public const string PARAMETER = 'manual_language';

    /**
     * @return list<string>
     */
    public static function all(): array {
        return array_map(strval(...), array_keys(self::configured()));
    }

    /**
     * Name shown to readers for each language: the one of the configuration, or the one of the translation.
     *
     * @return array<string, string>
     */
    public static function labels(): array {
        $labels = [];

        foreach (self::configured() as $language => $label) {
            $labels[$language] = $label ?? self::using($language, ManualText::languageName(...)) ?? $language;
        }

        return $labels;
    }

    /**
     * Name in the format of ISO 15897, which Laravel uses for its language folders: "pt-br" becomes "pt_BR".
     */
    public static function canonical(string $language): string {
        $parts = explode('_', str_replace('-', '_', trim($language)));

        foreach ($parts as $position => $part) {
            $parts[$position] = match (true) {
                $position === 0 => strtolower($part),
                strlen($part) === 2 => strtoupper($part), // Territory: "BR".
                strlen($part) === 4 => ucfirst(strtolower($part)), // Script: "Hant".
                default => $part,
            };
        }

        return implode('_', $parts);
    }

    /**
     * Whether readers can choose the language in the manual itself.
     */
    public static function switcher(): bool {
        return (bool) config('manual.language_switcher', true) && count(self::configured()) > 1;
    }

    /**
     * The language of the configuration with this exact name. The value may come from the visitor.
     */
    public static function find(mixed $language): ?string {
        return in_array($language, self::all(), strict: true) ? $language : null;
    }

    /**
     * The language of the application, another variant of it, or the first one of the list. Always a
     * name from the configuration, because a visitor may be able to choose the locale.
     */
    public static function current(): ?string {
        $languages = self::all();
        $locale = self::normalize((string) config('manual.locale') ?: app()->getLocale());

        foreach ([fn(string $name): string => $name, fn(string $name): string => explode('_', $name)[0]] as $form) {
            foreach ($languages as $language) {
                if ($form(self::normalize($language)) === $form($locale)) {
                    return $language;
                }
            }
        }

        return $languages[0] ?? null;
    }

    /**
     * The current language and then the others, where a page that is not translated is searched.
     *
     * @return non-empty-list<string|null>
     */
    public static function byPreference(): array {
        return array_values(array_unique([self::current(), ...self::all()]));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function using(?string $language, Closure $callback): mixed {
        if ($language === null) {
            return $callback();
        }

        $previous = config('manual.locale');
        config(['manual.locale' => $language]);

        try {
            return $callback();
        } finally {
            config(['manual.locale' => $previous]);
        }
    }

    /**
     * Names in the format of ISO 15897. Accepts ['en', 'es'] and ['en' => 'English', 'es' => 'Español'].
     *
     * @return array<string, string|null>
     */
    private static function configured(): array {
        $languages = [];

        foreach ((array) config('manual.languages', []) as $key => $value) {
            $languages[self::canonical(is_string($key) ? $key : (string) $value)] ??= is_string($key) ? (string) $value : null;
        }

        unset($languages['']);

        return $languages;
    }

    private static function normalize(string $language): string {
        return strtolower(str_replace('-', '_', $language));
    }
}
