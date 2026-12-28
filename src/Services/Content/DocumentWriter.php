<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Content;

use AffonsoPaulo\Manual\Exceptions\DocumentStubNotFoundException;
use AffonsoPaulo\Manual\Exceptions\UnwritableDocumentException;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;
use Throwable;

/**
 * File operations shared by the commands that create documents.
 */
final class DocumentWriter {
    public function __construct(
        private readonly Filesystem $files,
    ) {
    }

    /**
     * A stub published to stubs/manual takes precedence over the bundled one.
     */
    public function stub(string $relativePath): string {
        foreach ([base_path('stubs/manual/' . $relativePath), $this->bundledStub($relativePath)] as $path) {
            if (is_file($path)) {
                return $this->files->get($path);
            }
        }

        throw new DocumentStubNotFoundException(sprintf('The manual stub "%s" could not be found.', $relativePath));
    }

    /**
     * @return list<string>  Paths relative to the given directory of bundled stubs.
     */
    public function bundledFiles(string $directory): array {
        $paths = array_map(
            fn(SplFileInfo $file): string => str_replace('\\', '/', substr($file->getPathname(), strlen($this->bundledStub($directory)) + 1)),
            $this->files->allFiles($this->bundledStub($directory)),
        );
        sort($paths);

        return $paths;
    }

    public function bundledDirectoryExists(string $directory): bool {
        return is_dir($this->bundledStub($directory));
    }

    public function exists(string $path): bool {
        if (is_dir($path)) {
            throw new UnwritableDocumentException(sprintf('The target manual path "%s" is a directory.', $path));
        }

        return is_file($path) || is_link($path); // A broken link would create the file it points to.
    }

    public function ensureDirectory(string $directory): void {
        try {
            $this->files->ensureDirectoryExists($directory);
        } catch (Throwable $exception) {
            throw new UnwritableDocumentException(sprintf('The directory "%s" could not be created.', $directory), previous: $exception);
        }
    }

    public function write(string $path, string $contents): void {
        $this->ensureDirectory(dirname($path));

        try {
            $written = $this->files->put($path, $contents);
        } catch (Throwable $exception) {
            throw new UnwritableDocumentException(sprintf('The manual document "%s" could not be written.', $path), previous: $exception);
        }

        if ($written === false) {
            throw new UnwritableDocumentException(sprintf('The manual document "%s" could not be written.', $path));
        }
    }

    private function bundledStub(string $relativePath): string {
        return dirname(__DIR__, 2) . '/Console/stubs/' . $relativePath;
    }
}
