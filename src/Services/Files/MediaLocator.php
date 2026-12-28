<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Files;

use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\Video;
use finfo;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Finds the images and videos that may be served, from the "_media" folder. Their route and "manual:build" share
 * these rules.
 */
final class MediaLocator {
    public const array EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico', ...Video::EXTENSIONS];

    public function __construct(
        private readonly ConfigRepository $config,
        private readonly ManualPathResolver $paths,
        private readonly SharedFolders $folders,
    ) {
    }

    /**
     * @param  string  $path  Relative to the source folder.
     * @return array{path: string, type: string}|null
     */
    public function find(string $path): ?array {
        if (! (bool) $this->config->get('manual.media.enabled', true)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $allowed = (array) $this->config->get('manual.media.extensions', self::EXTENSIONS);

        if (! in_array($extension, array_map(strtolower(...), $allowed), strict: true)) {
            return null;
        }

        $file = $this->folders->locate($this->paths->mediaFolder(), $path)['file'] ?? null;

        if ($file === null) {
            return null;
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: '';

        if ($extension === 'svg' && str_starts_with($type, 'text/') && $this->isSvg($file)) {
            $type = 'image/svg+xml';
        } elseif ($extension === 'ogv' && $type === 'application/ogg') {
            $type = 'video/ogg';
        }

        return str_starts_with($type, Video::isFile($path) ? 'video/' : 'image/') ? ['path' => $file, 'type' => $type] : null;
    }

    /**
     * The subtitles beside a video, "tour.vtt" for "tour.mp4", which the player asks for.
     *
     * @param  string  $path  Relative to the source folder.
     * @return array{path: string, type: string}|null
     */
    public function findSubtitles(string $path): ?array {
        if (! (bool) $this->config->get('manual.media.enabled', true) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'vtt') {
            return null;
        }

        $file = $this->folders->locate($this->paths->mediaFolder(), $path)['file'] ?? null;

        return $file !== null && $this->isSubtitles($file) ? ['path' => $file, 'type' => 'text/vtt'] : null;
    }

    /**
     * The file has to start with this word, or browsers ignore it.
     */
    private function isSubtitles(string $file): bool {
        return is_readable($file) && preg_match('/\A(?:\xEF\xBB\xBF)?WEBVTT(?:[ \t\r\n]|\z)/', (string) file_get_contents($file, length: 16)) === 1;
    }

    /**
     * The subtitles in the language of the page, or the ones that are for every language.
     *
     * @param  string  $path  Relative to the source folder.
     * @return string|null  Relative to the source folder.
     */
    public function subtitlesOf(string $path): ?string {
        $subtitles = Video::isFile($path) ? preg_replace('/\.[^.\/]+$/', '.vtt', $path) : null;

        if ($subtitles === null || $this->findSubtitles($subtitles) === null || ! $this->hasExactName($subtitles)) {
            return null;
        }

        $folder = $this->paths->mediaFolder();
        $root = $this->folders->locate($folder, $subtitles)['root'] ?? null;

        // The ones of a third language would not help.
        return in_array($root, [$this->paths->sourcePath(), $this->paths->rootPath(), $this->folders->locate($folder, $path)['root'] ?? ''], strict: true) ? $subtitles : null;
    }

    /**
     * Subtitles that nobody will see.
     *
     * @return list<string>
     */
    public function subtitleProblems(): array {
        $folders = (bool) $this->config->get('manual.media.enabled', true) ? $this->folders->names($this->paths->mediaFolder()) : [];
        $videos = array_map(fn(string $name): string => (string) preg_replace('/\.[^.\/]+$/', '', $name), array_filter(array_merge(...array_values($folders)), Video::isFile(...)));
        $problems = [];

        foreach ($folders as $root => $names) {
            // "es/", in the folder of a language.
            $language = ltrim(substr($root, strlen($this->paths->rootPath())) . '/', '/\\');

            foreach (preg_grep('/\.(?:vtt|srt)$/i', $names) ?: [] as $name) {
                $video = substr($name, 0, -4);
                $isSrt = strtolower(substr($name, -4)) === '.srt';
                $problem = match (true) {
                    ! in_array($video, $videos, strict: true) => 'has no video with the same name, so it is never shown.',
                    $isSrt => in_array($video . '.vtt', $names, strict: true) ? null : 'is not shown, because browsers only read subtitles in ".vtt". Convert the file.',
                    ! str_ends_with($name, '.vtt') => 'is not shown, because its extension must be in lower case.',
                    ! $this->isSubtitles($root . '/' . $name) => 'is not shown, because its first line is not "WEBVTT".',
                    default => null,
                };

                if ($problem !== null) {
                    $problems[] = sprintf('"%s%s" %s', $language, $name, $problem);
                }
            }
        }

        return $problems;
    }

    public function hasExactName(string $path): bool {
        return $this->folders->hasExactName($this->paths->mediaFolder(), $path);
    }

    /**
     * "search.dark.png" for "search.png", when it is in the same folder of the same language.
     *
     * @param  string  $path  Relative to the source folder.
     * @return string|null  Relative to the source folder.
     */
    public function darkVersion(string $path): ?string {
        $folder = $this->paths->mediaFolder();
        $dark = (string) preg_replace('/(?<!\.dark)(\.[^.\/]+)$/i', '.dark$1', $path);
        $root = $dark === $path || Video::isFile($path) ? null : $this->folders->locate($folder, $path)['root'] ?? null;

        return $root !== null && $this->folders->has($root, $folder, $dark) ? $dark : null;
    }

    /**
     * Dark versions left without the light one.
     *
     * @return list<string>  Relative to the source folder.
     */
    public function orphanDarkVersions(): array {
        return array_values(array_filter($this->all(), function (string $name): bool {
            $light = (string) preg_replace('/\.dark(\.[^.\/]+)$/i', '$1', $name);

            return $light !== $name && ! Video::isFile($name) && $this->find($light) === null;
        }));
    }

    /**
     * A cached page knows which images and videos exist, and the size of some of them.
     */
    public function signature(): string {
        return $this->folders->signature($this->paths->mediaFolder());
    }

    /**
     * @return list<string>  Every image and video, relative to the source folder.
     */
    public function all(): array {
        return $this->folders->all($this->paths->mediaFolder());
    }

    /**
     * Files that start with a comment or a blank line are not recognized by fileinfo.
     */
    private function isSvg(string $file): bool {
        $start = (string) file_get_contents($file, length: 65536);

        return preg_match('/\A(?:\xEF\xBB\xBF)?(?:\s++|<!--.*?-->|<\?.*?\?>|<![^>]*>)*+<svg[\s>]/s', $start) === 1;
    }
}
