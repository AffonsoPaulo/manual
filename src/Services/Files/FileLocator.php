<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Files;

use AffonsoPaulo\Manual\Services\ManualPathResolver;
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

        $found = $this->folders->locate($this->paths->filesFolder(), $path);
        $file = $found['file'] ?? null;

        // The index.md of a folder has its rules. See FileRules. Windows also opens a file by a short name, such as "ENV~1".
        return $file === null || preg_match('~/\.~', $found['name']) === 1 || strtolower(basename($file)) === 'index.md' || ! is_readable($file) ? null : ['path' => $file, 'type' => (new finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream'];
    }

    public function enabled(): bool {
        return (bool) $this->config->get('manual.files.enabled', true);
    }

    public function hasExactName(string $path): bool {
        return $this->folders->hasExactName($this->paths->filesFolder(), $path);
    }

    /**
     * Whether the browser shows the file, or saves it. SVG and HTML can carry scripts. The detected type decides,
     * whatever the extension says.
     */
    public static function opensInTheBrowser(string $type, string $path): bool {
        return preg_match('~^(?:image/(?!svg)|audio/|video/|application/pdf$)~', $type) === 1
            && strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'svg';
    }

    /**
     * What a page tells about a file.
     *
     * @return array{size: int, opens: bool}|null
     */
    public function details(string $path): ?array {
        $file = $this->find($path);

        return $file === null ? null : ['size' => (int) filesize($file['path']), 'opens' => self::opensInTheBrowser($file['type'], $path)];
    }

    /**
     * Changes when a file is added, renamed, replaced or removed.
     */
    public function signature(): string {
        return $this->folders->signature($this->paths->filesFolder());
    }

    /**
     * @return list<string>  Every file, relative to the source folder.
     */
    public function all(): array {
        return $this->folders->all($this->paths->filesFolder());
    }
}
