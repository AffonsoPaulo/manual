<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

/**
 * How to show a video, written like an image: "![What it shows](@media/tour.mp4)".
 */
final readonly class Video {
    public const array EXTENSIONS = ['mp4', 'webm', 'ogv', 'mov', 'm4v'];

    private const string FILE = '~^[^?#]*\.(?:mp4|webm|ogv|mov|m4v)(?:[?#]|$)~i';

    private function __construct(
        /** Whether it is a file, and not the player of a site. */
        public bool $isFile,
        public string $url,
    ) {
    }

    /**
     * Whether the address ends as a file of video does, wherever it is.
     */
    public static function isFile(string $url): bool {
        return preg_match(self::FILE, $url) === 1;
    }

    /**
     * Null when the address is not of a video. Any other site inside the page could pass for a part of the manual.
     */
    public static function from(string $url): ?self {
        $url = trim($url);

        // parse_url() reads "javascript:1/x.mp4" as a site with a port.
        if (preg_match('~^(?:https?://|/)[^\x00-\x1F\x7F]*$~iD', $url) !== 1) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return null;
        }

        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);
        $host = (string) preg_replace('/^(?:www|m)\./', '', strtolower($parts['host'] ?? ''));
        $start = is_string($query['t'] ?? $query['start'] ?? null) ? self::seconds($query['t'] ?? $query['start']) : 0;

        $youtube = match ($host) {
            'youtu.be' => ltrim($path, '/'),
            'youtube.com', 'youtube-nocookie.com' => $query['v'] ?? (string) preg_replace('~^/(?:embed|shorts|live)/~', '', $path),
            default => null,
        };

        if (is_string($youtube) && preg_match('/^[\w-]{6,20}$/', $youtube)) {
            return new self(false, 'https://www.youtube-nocookie.com/embed/' . $youtube . ($start > 0 ? '?start=' . $start : ''));
        }

        // A private video has a second code after its number.
        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], strict: true) && preg_match('~^/(?:video/)?(\d+)(?:/(\w+))?$~', $path, $matches)) {
            $code = $matches[2] ?? (is_string($query['h'] ?? null) && ctype_alnum($query['h']) ? $query['h'] : '');

            return new self(false, 'https://player.vimeo.com/video/' . $matches[1] . ($code === '' ? '' : '?h=' . $code));
        }

        // A file of the public folder or of any address.
        return preg_match(self::FILE, $url) && ($host !== '' || str_starts_with($path, '/')) ? new self(true, $url) : null;
    }

    /**
     * "90", "90s" and "1m30s".
     */
    private static function seconds(string $time): int {
        return preg_match('/^(?:(\d{1,3})h)?(?:(\d{1,4})m)?(?:(\d{1,6})s?)?$/', $time, $matches)
            ? (int) ($matches[1] ?? 0) * 3600 + (int) ($matches[2] ?? 0) * 60 + (int) ($matches[3] ?? 0)
            : 0;
    }
}
