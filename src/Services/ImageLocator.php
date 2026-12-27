<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use finfo;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Normalizer;

/**
 * Finds the images that may be served. The image route and "manual:build" share these rules.
 */
final class ImageLocator {
    private const array EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico'];

    public function __construct(
        private readonly ConfigRepository $config,
        private readonly ManualPathResolver $paths,
    ) {
    }

    /**
     * @param  string  $path  Relative to the source folder.
     * @return array{path: string, type: string}|null
     */
    public function find(string $path): ?array {
        if (! (bool) $this->config->get('manual.images.enabled', true) || str_contains($path, "\0")) {
            return null;
        }

        foreach (explode('/', str_replace('\\', '/', $path)) as $segment) {
            if (in_array($segment, ['', '.', '..'], strict: true)) {
                return null;
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $allowed = (array) $this->config->get('manual.images.extensions', self::EXTENSIONS);

        if (! in_array($extension, array_map(strtolower(...), $allowed), strict: true)) {
            return null;
        }

        // The real paths are compared, so a symbolic link cannot lead out of the images folder.
        $folder = realpath($this->paths->imagesPath());
        $file = false;

        // The same accent can be written in two ways, and macOS often uses the other one in file names.
        foreach (array_filter([$path, Normalizer::normalize($path), Normalizer::normalize($path, Normalizer::FORM_D)]) as $candidate) {
            $file = $file ?: realpath($this->paths->sourcePath() . DIRECTORY_SEPARATOR . $candidate);
        }

        if ($folder === false || $file === false || ! is_file($file) || ! str_starts_with($file, $folder . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: '';

        if ($extension === 'svg' && str_starts_with($type, 'text/') && $this->isSvg($file)) {
            $type = 'image/svg+xml';
        }

        return str_starts_with($type, 'image/') ? ['path' => $file, 'type' => $type] : null;
    }

    /**
     * Windows and macOS open "Photo.PNG" when the file is "photo.png". Most servers do not.
     *
     * @param  string  $path  Relative to the source folder.
     */
    public function hasExactName(string $path): bool {
        $folder = $this->paths->sourcePath();

        foreach (explode('/', $path) as $name) {
            // A folder that cannot be listed says nothing about the name.
            $names = @scandir($folder) ?: [$name];

            if (! in_array(Normalizer::normalize($name), array_map(Normalizer::normalize(...), $names), strict: true)) {
                return false;
            }

            $folder .= DIRECTORY_SEPARATOR . $name;
        }

        return true;
    }

    /**
     * Files that start with a comment or a blank line are not recognized by fileinfo.
     */
    private function isSvg(string $file): bool {
        $start = (string) file_get_contents($file, length: 65536);

        return preg_match('/\A(?:\xEF\xBB\xBF)?(?:\s++|<!--.*?-->|<\?.*?\?>|<![^>]*>)*+<svg[\s>]/s', $start) === 1;
    }
}
