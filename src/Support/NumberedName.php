<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * A number and a dot before the name of a file or folder set its position: "1.first-steps".
 * The number is left out of the address and of the label. Without the dot it is part of the name,
 * as in "2024-report" and "404-error". So are versions, such as "2.0-changes" and "12.x-upgrade".
 */
final class NumberedName {
    private const string PATTERN = '/^(\d+)\.\s*(?=[^\d\s._-])(?!x(?:[^\p{L}\p{N}]|$))/iu';

    public static function position(string $name): ?int {
        return preg_match(self::PATTERN, $name, $matches) ? (int) $matches[1] : null;
    }

    public static function without(string $name): string {
        return preg_replace(self::PATTERN, '', $name) ?? $name;
    }
}
