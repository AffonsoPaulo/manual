<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

use Illuminate\Support\Str;

/**
 * Readable label for a file or folder without a title: "accounts-payable" becomes "Accounts payable".
 */
final class FileLabel {
    public static function of(string $name): string {
        $words = preg_split('/[-_\s]+/u', NumberedName::without($name), -1, PREG_SPLIT_NO_EMPTY) ?: [$name];

        // Only the first letter changes, so names and acronyms such as GitHub and FAQ stay as written.
        return Str::ucfirst(implode(' ', $words));
    }
}
