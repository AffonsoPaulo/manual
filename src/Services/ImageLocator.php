<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use finfo;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Normalizer;
use ServeraCloud\Manual\Support\ManualLanguages;
use Symfony\Component\Finder\Finder;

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

        $file = $this->locate($path)['file'] ?? null;

        if ($file === null) {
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
        $root = $this->locate($path)['root'] ?? null;

        return $root !== null && $this->isExactName($root, $path);
    }

    /**
     * "search.dark.png" for "search.png", when it is in the same folder of the same language.
     *
     * @param  string  $path  Relative to the source folder.
     * @return string|null  Relative to the source folder.
     */
    public function darkVersion(string $path): ?string {
        $dark = (string) preg_replace('/(?<!\.dark)(\.[^.\/]+)$/i', '.dark$1', $path);
        $root = $dark === $path ? null : $this->locate($path)['root'] ?? null;

        return $root !== null && $this->fileInside($root, $dark) !== null && $this->isExactName($root, $dark) ? $dark : null;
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
     * Changes when an image is added, renamed or removed. A cached page knows which ones exist.
     */
    public function signature(): string {
        return sha1((string) json_encode($this->names(), JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /**
     * @return list<string>  Every image, relative to the source folder.
     */
    public function all(): array {
        return array_values(array_unique(array_merge(...array_values($this->names()))));
    }

    /**
     * @return array<string, list<string>>  Images of each folder, relative to the source folder.
     */
    private function names(): array {
        $names = [];

        foreach ($this->roots() as $root) {
            $folder = $root . DIRECTORY_SEPARATOR . $this->paths->imagesFolder();
            $names[$root] = [];

            if (is_dir($folder) && is_readable($folder)) {
                foreach (Finder::create()->files()->ignoreUnreadableDirs()->in($folder)->sortByName() as $file) {
                    $names[$root][] = $this->paths->imagesFolder() . '/' . str_replace('\\', '/', $file->getRelativePathname());
                }
            }
        }

        return $names;
    }

    /**
     * @return array{root: string, file: string}|null
     */
    private function locate(string $path): ?array {
        foreach ($this->roots() as $root) {
            $file = $this->fileInside($root, $path);

            if ($file !== null) {
                return ['root' => $root, 'file' => $file];
            }
        }

        return null;
    }

    /**
     * The folder of the current language, the shared one, and the other languages, whose pages
     * are shown while they are not translated.
     *
     * @return list<string>
     */
    private function roots(): array {
        $languages = array_map($this->paths->languagePath(...), ManualLanguages::byPreference());

        return array_values(array_unique([$languages[0], $this->paths->rootPath(), ...$languages]));
    }

    private function fileInside(string $root, string $path): ?string {
        // The real paths are compared, so a symbolic link cannot lead out of the images folder.
        $folder = realpath($root . DIRECTORY_SEPARATOR . $this->paths->imagesFolder());
        $file = false;

        // The same accent can be written in two ways, and macOS often uses the other one in file names.
        foreach (array_filter([$path, Normalizer::normalize($path), Normalizer::normalize($path, Normalizer::FORM_D)]) as $candidate) {
            $file = $file ?: realpath($root . DIRECTORY_SEPARATOR . $candidate);
        }

        return $folder !== false && $file !== false && is_file($file) && str_starts_with($file, $folder . DIRECTORY_SEPARATOR)
            ? $file
            : null;
    }

    private function isExactName(string $folder, string $path): bool {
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
