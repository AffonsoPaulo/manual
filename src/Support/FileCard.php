<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

/**
 * How to show the address written in "[!FILE url="…"]".
 */
final readonly class FileCard {
    private const array ICONS = [
        'film' => 'mp4|webm|ogv|mov|m4v|avi|mkv',
        'music' => 'mp3|wav|ogg|m4a|flac',
        'image' => 'png|jpg|jpeg|gif|webp|avif|svg|ico',
        'file-text' => 'pdf|doc|docx|odt|rtf|txt|md',
        'file-spreadsheet' => 'xls|xlsx|xlsm|ods|csv|tsv',
        'presentation' => 'ppt|pptx|odp|key',
        'file-archive' => 'zip|rar|7z|tar|gz',
    ];

    private function __construct(
        public string $url,
        public string $name,
        /** Such as "PDF · 1.2 MB". The site, when the address does not say what the file is. */
        public string $details,
        public string $icon,
        /** Null when it is not a file of the manual, and only the site knows. */
        public ?bool $opens,
    ) {
    }

    /**
     * Null when the address is not of a file.
     *
     * @param  array{size: int, opens: bool}|null  $file  Of a file of the manual.
     */
    public static function from(string $url, ?array $file = null): ?self {
        $url = trim($url);

        // The text itself, because parse_url() reads "javascript:1/x" as a site with a port. Browsers skip control
        // characters, and read "\" as "/".
        if (preg_match('~^(?:https?://[^/]|//[^/]|/[^/]|@files?/[^/])[^\x00-\x1F\x7F]*$~iD', str_replace('\\', '/', $url)) !== 1) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return null;
        }

        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';

        $name = rawurldecode(basename($path));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $extension = preg_match('/^[a-z0-9]{1,10}$/', $extension) === 1 ? $extension : '';

        return new self(
            $url,
            $name === '' ? $host : $name,
            implode(' · ', array_filter([$extension === '' ? ($file === null ? $host : '') : strtoupper($extension), $file === null ? '' : self::size($file['size'])], filled(...))),
            self::icon($extension),
            $file['opens'] ?? null,
        );
    }

    private static function icon(string $extension): string {
        foreach (self::ICONS as $icon => $extensions) {
            if (in_array($extension, explode('|', $extensions), strict: true)) {
                return $icon;
            }
        }

        return 'file';
    }

    private static function size(int $bytes): string {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $bytes;

        // 1023.6 KB would be shown as "1024 KB".
        while (round($size) >= 1024 && count($units) > 1) {
            $size /= 1024;
            array_shift($units);
        }

        $decimals = $size < 10 && in_array($units[0], ['MB', 'GB'], strict: true) ? 1 : 0;

        return number_format($size, $decimals, ManualText::get('decimal_separator'), '') . ' ' . $units[0];
    }
}
