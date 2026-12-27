<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * Two digits before the name of a file or folder set its position: "01-first-steps".
 * The number is left out of the address and of the label. Names such as "2024-report",
 * "404-error", "2-factor" and "10-12-meeting" are not numbered.
 */
final class NumberedName {
    private const string PATTERN = '/^(\d{2})(?:\.(?=\s))?[-_\s]+(?=[^\d\s_-])/u';

    public static function position(string $name): ?int {
        return preg_match(self::PATTERN, $name, $matches) ? (int) $matches[1] : null;
    }

    public static function without(string $name): string {
        return preg_replace(self::PATTERN, '', $name) ?? $name;
    }
}
