<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services;

use AffonsoPaulo\Manual\Data\ResolvedDocumentPath;
use AffonsoPaulo\Manual\Exceptions\InvalidDocumentPathException;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\NumberedName;
use AffonsoPaulo\Manual\Support\RealPath;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Normalizer;

final class ManualPathResolver {
    public function __construct(
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * Folder with the pages of the current language.
     */
    public function sourcePath(): string {
        return $this->languagePath(ManualLanguages::current());
    }

    public function languagePath(?string $language): string {
        return $this->rootPath() . ($language === null ? '' : DIRECTORY_SEPARATOR . $language);
    }

    /**
     * Folder of the configuration, which holds one folder for each language when there are several.
     */
    public function rootPath(): string {
        // Never the root of the application, not even with an empty value: every Markdown file in it would be a page.
        $configured = trim((string) $this->config->get('manual.source_path')) ?: 'docs/manual';

        if ($this->isAbsolutePath($configured)) {
            return rtrim($configured, DIRECTORY_SEPARATOR);
        }

        return rtrim(base_path($configured), DIRECTORY_SEPARATOR);
    }

    /**
     * Folder of the images and videos, shared by every language.
     */
    public function mediaPath(): string {
        return $this->rootPath() . DIRECTORY_SEPARATOR . $this->mediaFolder();
    }

    /**
     * Folder of the files to download, shared by every language.
     */
    public function filesPath(): string {
        return $this->rootPath() . DIRECTORY_SEPARATOR . $this->filesFolder();
    }

    /**
     * Name of the folder of the images and videos. Absolute paths are not supported.
     */
    public function mediaFolder(): string {
        return $this->folder('manual.media.path', '_media');
    }

    /**
     * Name of the folder of the files to download.
     */
    public function filesFolder(): string {
        return $this->folder('manual.files.path', '_files');
    }

    private function folder(string $setting, string $default): string {
        $configured = trim((string) $this->config->get($setting, $default));
        $folder = $this->isAbsolutePath($configured) || str_starts_with($configured, '/')
            ? ''
            : self::normalizeRoutePath($configured);

        return $folder === '' ? $default : $folder;
    }

    public function resolveDocumentPath(string $path): ResolvedDocumentPath {
        $normalized = $this->normalizeDocumentPath($path);
        $absolutePath = $this->joinPaths($this->sourcePath(), $normalized);

        $this->guardExistingAncestors($absolutePath);

        [$directorySegments, $basename, $isIndex] = self::sourcePathParts($normalized);

        return new ResolvedDocumentPath(
            absolutePath: $absolutePath,
            relativePath: $normalized,
            directorySegments: $directorySegments,
            basename: $basename,
            isIndex: $isIndex,
        );
    }

    /**
     * Collapses separators and dot segments of a public route path.
     */
    public static function normalizeRoutePath(string $routePath): string {
        $segments = [];

        foreach (explode('/', str_replace('\\', '/', $routePath)) as $segment) {
            $segment = trim($segment);

            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    private function normalizeDocumentPath(string $path): string {
        if (str_contains($path, "\0")) {
            throw new InvalidDocumentPathException('Manual document paths cannot contain null bytes.');
        }

        $trimmed = trim($path);

        if ($trimmed === '') {
            throw new InvalidDocumentPathException('Manual document paths cannot be empty.');
        }

        // A leading slash is absolute on every platform, not only where it is the separator.
        if ($this->isAbsolutePath($trimmed) || str_starts_with($trimmed, '/') || str_starts_with($trimmed, '\\')) {
            throw new InvalidDocumentPathException(sprintf(
                'The manual document path "%s" must be relative to manual.source_path.',
                $path,
            ));
        }

        $normalized = trim(str_replace('\\', '/', $trimmed), '/');

        if ($normalized === '') {
            throw new InvalidDocumentPathException('Manual document paths cannot be empty.');
        }

        $segments = explode('/', $normalized);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidDocumentPathException(sprintf(
                    'The manual document path "%s" contains an invalid path segment.',
                    $path,
                ));
            }
        }

        $lastSegmentIndex = count($segments) - 1;

        if (! preg_match('/\.md$/i', $segments[$lastSegmentIndex])) {
            $segments[$lastSegmentIndex] .= '.md';
        }

        return implode('/', $segments);
    }

    private function guardExistingAncestors(string $absolutePath): void {
        $sourcePath = $this->sourcePath();
        $resolvedSourcePath = RealPath::of($sourcePath);
        $resolvedTargetAncestor = $this->resolvedExistingPath(dirname($absolutePath));

        if ($resolvedTargetAncestor === null) {
            return;
        }

        if ($resolvedSourcePath !== null) {
            if (! $this->pathIsWithin($resolvedTargetAncestor, $resolvedSourcePath)) {
                throw new InvalidDocumentPathException(sprintf(
                    'The manual document path "%s" resolves outside of manual.source_path.',
                    $absolutePath,
                ));
            }

            $resolvedTargetPath = $this->resolvedExistingPath($absolutePath);

            if ($resolvedTargetPath !== null && ! $this->pathIsWithin($resolvedTargetPath, $resolvedSourcePath)) {
                throw new InvalidDocumentPathException(sprintf(
                    'The manual document path "%s" resolves outside of manual.source_path.',
                    $absolutePath,
                ));
            }

            return;
        }

        $resolvedSourceAncestor = $this->resolvedExistingPath($sourcePath);

        if ($resolvedSourceAncestor !== null && ! $this->pathIsWithin($resolvedTargetAncestor, $resolvedSourceAncestor)) {
            throw new InvalidDocumentPathException(sprintf(
                'The manual document path "%s" resolves outside of manual.source_path.',
                $absolutePath,
            ));
        }
    }

    private function resolvedExistingPath(string $path): ?string {
        $existing = $this->nearestExistingPath($path);

        if ($existing === null) {
            return null;
        }

        $resolved = RealPath::of($existing);

        return $resolved === null ? null : rtrim($resolved, DIRECTORY_SEPARATOR);
    }

    private function nearestExistingPath(string $path): ?string {
        $current = $path;

        while ($current !== '' && ! file_exists($current)) {
            $parent = dirname($current);

            if ($parent === $current) {
                break;
            }

            $current = $parent;
        }

        return file_exists($current) ? $current : null;
    }

    private function pathIsWithin(string $path, string $basePath): bool {
        $normalizedPath = $this->normalizeComparisonPath($path);
        $normalizedBasePath = $this->normalizeComparisonPath($basePath);

        return $normalizedPath === $normalizedBasePath
            || str_starts_with($normalizedPath, $normalizedBasePath . DIRECTORY_SEPARATOR);
    }

    private function normalizeComparisonPath(string $path): string {
        $normalized = rtrim($path, DIRECTORY_SEPARATOR);

        if (DIRECTORY_SEPARATOR === '\\') {
            return strtolower($normalized);
        }

        return $normalized;
    }

    private function joinPaths(string $basePath, string $relativePath): string {
        return rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    /**
     * @return array{0: list<string>, 1: string, 2: bool}
     */
    public static function sourcePathParts(string $relativePath): array {
        $parts = explode('/', $relativePath);
        $filename = array_pop($parts);
        $basename = pathinfo((string) $filename, PATHINFO_FILENAME);
        $isIndex = strtolower($basename) === 'index';

        return [$parts, $basename, $isIndex];
    }

    /**
     * The address of a file, without what its settings may change.
     */
    public static function routePathOf(string $relativePath): string {
        [$directorySegments, $basename, $isIndex] = self::sourcePathParts($relativePath);

        $path = implode('/', array_map(
            NumberedName::without(...),
            $isIndex ? $directorySegments : [...$directorySegments, $basename],
        ));

        // macOS may write an accent in two characters, which nobody types.
        return Normalizer::normalize($path) ?: $path;
    }

    private function isAbsolutePath(string $path): bool {
        return str_starts_with($path, DIRECTORY_SEPARATOR) || str_starts_with($path, '//') || (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }
}
