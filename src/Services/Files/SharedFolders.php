<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Files;

use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\RealPath;
use Closure;
use Normalizer;
use Symfony\Component\Finder\Finder;

/**
 * Finds what the pages use from a folder such as "_media": first in the folder of the current language, then in the one
 * that every language shares, and then in the other languages, whose pages are shown while they are not translated.
 */
final class SharedFolders {
    /** @var array<string, array<string, list<string>>>|null Kept while "manual:build" goes through all the pages. */
    private ?array $known = null;

    /** @var array<string, string> */
    private array $signatures = [];

    public function __construct(private readonly ManualPathResolver $paths) {
    }

    /**
     * Reads each folder only once while the callback runs. In a request there is a single page, and the files may change.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function readOnce(Closure $callback): mixed {
        [$this->known, $this->signatures] = [[], []];

        try {
            return $callback();
        } finally {
            $this->known = null;
        }
    }

    /**
     * @param  string  $folder  Such as "_media".
     * @param  string  $path  Relative to the source folder, such as "_media/logo.svg".
     * @return array{root: string, file: string, name: string}|null  The name is where the file really is, relative to the root.
     */
    public function locate(string $folder, string $path): ?array {
        if (str_contains($path, "\0") || array_intersect(['', '.', '..'], explode('/', str_replace('\\', '/', $path))) !== []) {
            return null;
        }

        foreach ($this->roots() as $root) {
            $file = $this->fileInside($root, $folder, $path);

            if ($file !== null) {
                $name = substr($file, strlen((string) RealPath::of($root . DIRECTORY_SEPARATOR . $folder)));

                return ['root' => $root, 'file' => $file, 'name' => $folder . str_replace(DIRECTORY_SEPARATOR, '/', $name)];
            }
        }

        return null;
    }

    /**
     * Windows and macOS open "Photo.PNG" when the file is "photo.png". Most servers do not.
     */
    public function hasExactName(string $folder, string $path): bool {
        $root = $this->locate($folder, $path)['root'] ?? null;

        return $root !== null && $this->isExactName($root, $path);
    }

    /**
     * Whether a file is in one of the languages, with this exact name.
     */
    public function has(string $root, string $folder, string $path): bool {
        return $this->fileInside($root, $folder, $path) !== null && $this->isExactName($root, $path);
    }

    /**
     * @return array<string, list<string>>  Files of each language, relative to the source folder.
     */
    public function names(string $folder): array {
        $roots = $this->roots();
        $key = $this->key($folder, $roots);

        if (isset($this->known[$key])) {
            return $this->known[$key];
        }

        $names = [];

        foreach ($roots as $root) {
            $path = $root . DIRECTORY_SEPARATOR . $folder;
            $names[$root] = [];

            if (is_dir($path) && is_readable($path)) {
                foreach (Finder::create()->files()->ignoreUnreadableDirs()->in($path)->sortByName() as $file) {
                    $names[$root][] = $folder . '/' . str_replace('\\', '/', $file->getRelativePathname());
                }
            }
        }

        if ($this->known !== null) {
            $this->known[$key] = $names;
        }

        return $names;
    }

    /**
     * Changes when a file is added, renamed, replaced or removed.
     */
    public function signature(string $folder): string {
        $key = $this->key($folder, $this->roots());

        if ($this->known !== null && isset($this->signatures[$key])) {
            return $this->signatures[$key];
        }

        $files = [];

        foreach ($this->names($folder) as $root => $names) {
            foreach ($names as $name) {
                $path = $root . DIRECTORY_SEPARATOR . $name;
                $files[] = [$path, @filemtime($path), @filesize($path)];
            }
        }

        return $this->signatures[$key] = sha1((string) json_encode($files, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /**
     * @param  list<string>  $roots
     */
    private function key(string $folder, array $roots): string {
        return implode('|', [$folder, ...$roots]);
    }

    /**
     * @return list<string>  Every file, relative to the source folder, without the ones that only have rules.
     */
    public function all(string $folder): array {
        return array_values(preg_grep('~/index\.md$~i', array_unique(array_merge(...array_values($this->names($folder)))), PREG_GREP_INVERT) ?: []);
    }

    /**
     * @return list<string>
     */
    private function roots(): array {
        $languages = array_map($this->paths->languagePath(...), ManualLanguages::byPreference());

        return array_values(array_unique([$languages[0], $this->paths->rootPath(), ...$languages]));
    }

    private function fileInside(string $root, string $folder, string $path): ?string {
        // The real paths are compared, so a symbolic link cannot lead out of the folder.
        $folder = RealPath::of($root . DIRECTORY_SEPARATOR . $folder);
        $file = null;

        // The same accent can be written in two ways, and macOS often uses the other one in file names.
        foreach (array_filter([$path, Normalizer::normalize($path), Normalizer::normalize($path, Normalizer::FORM_D)]) as $candidate) {
            $file ??= RealPath::of($root . DIRECTORY_SEPARATOR . $candidate);
        }

        return $folder !== null && $file !== null && is_file($file) && str_starts_with($file, $folder . DIRECTORY_SEPARATOR)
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
}
