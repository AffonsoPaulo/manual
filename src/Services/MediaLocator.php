<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use finfo;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use ServeraCloud\Manual\Support\Video;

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
