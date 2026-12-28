<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use finfo;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Finds the images that may be served. The image route and "manual:build" share these rules.
 */
final class ImageLocator {
    private const array EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico'];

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
        if (! (bool) $this->config->get('manual.images.enabled', true)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $allowed = (array) $this->config->get('manual.images.extensions', self::EXTENSIONS);

        if (! in_array($extension, array_map(strtolower(...), $allowed), strict: true)) {
            return null;
        }

        $file = $this->folders->locate($this->paths->imagesFolder(), $path)['file'] ?? null;

        if ($file === null) {
            return null;
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: '';

        if ($extension === 'svg' && str_starts_with($type, 'text/') && $this->isSvg($file)) {
            $type = 'image/svg+xml';
        }

        return str_starts_with($type, 'image/') ? ['path' => $file, 'type' => $type] : null;
    }

    public function hasExactName(string $path): bool {
        return $this->folders->hasExactName($this->paths->imagesFolder(), $path);
    }

    /**
     * "search.dark.png" for "search.png", when it is in the same folder of the same language.
     *
     * @param  string  $path  Relative to the source folder.
     * @return string|null  Relative to the source folder.
     */
    public function darkVersion(string $path): ?string {
        $folder = $this->paths->imagesFolder();
        $dark = (string) preg_replace('/(?<!\.dark)(\.[^.\/]+)$/i', '.dark$1', $path);
        $root = $dark === $path ? null : $this->folders->locate($folder, $path)['root'] ?? null;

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

            return $light !== $name && $this->find($light) === null;
        }));
    }

    /**
     * What a cached page knows about the images: which ones exist, and the size of those with a dark version.
     */
    public function signature(): string {
        $names = $this->folders->names($this->paths->imagesFolder());
        $versions = [];

        // Reading the date of every image takes time, and only these have their size in the page.
        foreach ($names as $root => $files) {
            foreach (preg_grep('/\.dark\.[^.\/]+$/i', $files) ?: [] as $dark) {
                foreach ([$dark, (string) preg_replace('/\.dark(\.[^.\/]+)$/i', '$1', $dark)] as $name) {
                    $versions[] = [@filemtime($root . '/' . $name), @filesize($root . '/' . $name)];
                }
            }
        }

        return sha1((string) json_encode([$names, $versions], JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /**
     * @return list<string>  Every image, relative to the source folder.
     */
    public function all(): array {
        return $this->folders->all($this->paths->imagesFolder());
    }

    /**
     * Files that start with a comment or a blank line are not recognized by fileinfo.
     */
    private function isSvg(string $file): bool {
        $start = (string) file_get_contents($file, length: 65536);

        return preg_match('/\A(?:\xEF\xBB\xBF)?(?:\s++|<!--.*?-->|<\?.*?\?>|<![^>]*>)*+<svg[\s>]/s', $start) === 1;
    }
}
