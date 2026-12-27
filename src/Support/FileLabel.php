<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Illuminate\Support\Str;

/**
 * Readable label for a file or folder without a title: "first-steps" becomes "First Steps".
 */
final class FileLabel {
    public static function of(string $name): string {
        $words = preg_split('/[-_\s]+/u', NumberedName::without($name), -1, PREG_SPLIT_NO_EMPTY) ?: [$name];

        // Numbers and acronyms such as FAQ and API stay as written.
        return implode(' ', array_map(
            fn(string $word): string => preg_match('/^(?:\p{N}+|[\p{Lu}\p{N}]{2,}s?)$/u', $word) ? $word : Str::headline($word),
            $words,
        ));
    }
}
