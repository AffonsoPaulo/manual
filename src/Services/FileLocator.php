<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use finfo;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Finds the files offered for download, from the "_files" folder. Any type is accepted: whoever puts a file there wants
 * readers to have it.
 */
final class FileLocator {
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
        // Names that start with a dot are of the system or of an editor, such as ".env" and ".DS_Store".
        if (! $this->enabled() || preg_match('~(?:^|[/\\\\])\.~', $path)) {
            return null;
        }

        $file = $this->folders->locate($this->paths->filesFolder(), $path)['file'] ?? null;

        return $file === null || ! is_readable($file) ? null : ['path' => $file, 'type' => (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream'];
    }

    public function enabled(): bool {
        return (bool) $this->config->get('manual.files.enabled', true);
    }

    public function hasExactName(string $path): bool {
        return $this->folders->hasExactName($this->paths->filesFolder(), $path);
    }

    /**
     * @return list<string>  Every file, relative to the source folder.
     */
    public function all(): array {
        return $this->folders->all($this->paths->filesFolder());
    }
}
