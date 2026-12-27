<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Closure;

/**
 * Languages of the pages, each one in the folder with its name inside "manual.source_path".
 * Without "manual.languages" the pages have a single language and no folder of their own.
 */
final class ManualLanguages {
    /**
     * @return list<string>
     */
    public static function all(): array {
        return array_values(array_unique(array_filter(array_map(strval(...), (array) config('manual.languages', [])))));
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

    private static function normalize(string $language): string {
        return strtolower(str_replace('-', '_', $language));
    }
}
