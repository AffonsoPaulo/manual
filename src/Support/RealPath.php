<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

final class RealPath {
    /**
     * Where a path really is, or null when it does not exist. The second time is for Windows: a symbolic link may keep
     * the short name of a folder, as in "RUNNER~1", and would look like it leads somewhere else.
     */
    public static function of(string $path): ?string {
        $real = realpath($path);

        // realpath('') is the current folder.
        return $real === false ? null : (realpath($real) ?: $real);
    }
}
