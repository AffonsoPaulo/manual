<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

use Illuminate\Support\Str;

/**
 * What the author probably meant by a name that does not exist.
 */
final class Suggestion {
    /**
     * The closest name, or null when none is close enough to be a typing mistake.
     *
     * @param  iterable<string>  $names
     */
    public static function closest(string $written, iterable $names): ?string {
        $plain = self::plain($written);
        // A short name is easily one letter away from another one that has nothing to do with it.
        $limit = max(1, min(4, intdiv(strlen($plain) - 2, 4) + 1));
        $closest = null;

        // Such as an emoji.
        if ($plain === '') {
            return null;
        }

        foreach ($names as $name) {
            $distance = $name === $written ? $limit + 1 : self::distance($plain, self::plain($name), $limit);

            if ($distance <= $limit) {
                [$closest, $limit] = [$name, $distance - 1];
            }
        }

        return $closest;
    }

    /**
     * The closest file, or the only one with the same name in another folder.
     *
     * @param  list<string>  $paths
     */
    public static function closestFile(string $written, array $paths): ?string {
        $same = array_filter($paths, fn(string $path): bool => self::plain(basename($path)) === self::plain(basename($written)));

        return self::closest($written, $same) ?? (count($same) === 1 ? reset($same) : self::closest($written, $paths));
    }

    /**
     * The end of a warning.
     */
    public static function sentence(?string $suggestion): string {
        return $suggestion === null ? '' : sprintf('. Did you mean "%s"?', $suggestion);
    }

    private static function distance(string $written, string $name, int $limit): int {
        // Different sizes are reason enough, and measuring a long text takes time.
        if (abs(strlen($written) - strlen($name)) > $limit) {
            return $limit + 1;
        }

        // Letters out of order, as in "titel", are a single mistake.
        return $written !== $name && count_chars($written) === count_chars($name) ? 1 : levenshtein($written, $name);
    }

    private static function plain(string $name): string {
        return strtolower(Str::ascii($name));
    }
}
