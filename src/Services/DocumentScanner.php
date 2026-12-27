<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Filesystem\Filesystem;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\DocumentError;
use ServeraCloud\Manual\Data\Heading;
use ServeraCloud\Manual\Data\ManualManifest;
use ServeraCloud\Manual\Exceptions\DuplicateRouteException;
use ServeraCloud\Manual\Exceptions\DuplicateRouteNameException;
use ServeraCloud\Manual\Exceptions\InvalidFrontMatterException;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Exceptions\ReservedRouteException;
use ServeraCloud\Manual\Exceptions\UnreadableDocumentException;
use ServeraCloud\Manual\Support\ManualText;
use Symfony\Component\Finder\SplFileInfo;

final class DocumentScanner {
    public function __construct(
        private readonly Filesystem $files,
        private readonly ConfigRepository $config,
        private readonly ManualPathResolver $pathResolver,
        private readonly FrontMatterParser $frontMatterParser,
        private readonly ContentMetadataExtractor $contentMetadataExtractor,
        private readonly MarkdownHelperResolver $markdownHelperResolver,
        private readonly ManualCache $cache,
        private readonly PortableUrls $portableUrls,
    ) {
    }

    /**
     * The manifest with every URL pointing to the current origin.
     */
    public function scan(): ManualManifest {
        return $this->localize($this->scanPortable());
    }

    /**
     * The manifest as cached, with URLs still bound to the portable placeholder host.
     *
     * In strict mode the first invalid document throws. Otherwise invalid documents are
     * reported, left out of the manual and listed in the manifest errors.
     */
    public function scanPortable(?bool $strict = null): ManualManifest {
        $strict ??= (bool) $this->config->get('manual.strict', false);
        $sourcePath = $this->sourcePath();

        if (! $this->files->isDirectory($sourcePath)) {
            return ManualManifest::fromDocuments($sourcePath, sha1($sourcePath . '|empty'), []);
        }

        $markdownFiles = array_filter(
            $this->files->allFiles($sourcePath),
            fn(SplFileInfo $file): bool => strtolower($file->getExtension()) === 'md',
        );

        usort($markdownFiles, fn(SplFileInfo $left, SplFileInfo $right): int => strcmp(
            $this->relativePath($left),
            $this->relativePath($right),
        ));

        $signature = $this->signature($sourcePath, $markdownFiles);
        $payload = $this->cache->remember(
            $this->cache->key('manifest', $signature),
            fn(): array => $this->loadDocuments($sourcePath, $signature, $markdownFiles, $strict),
        );
        $errors = array_map(DocumentError::fromArray(...), $payload['errors']);

        if ($strict && $errors !== []) {
            throw $errors[0]->toException();
        }

        return ManualManifest::fromDocuments(
            $sourcePath,
            $signature,
            array_map(DocumentDescriptor::fromArray(...), $payload['documents']),
            $errors,
        );
    }

    public function localize(ManualManifest $manifest): ManualManifest {
        return $manifest->mapText($this->portableUrls->expand(...));
    }

    public function sourcePath(): string {
        return $this->pathResolver->sourcePath();
    }

    /**
     * @param  list<SplFileInfo>  $markdownFiles
     * @return array{documents: list<array<string, mixed>>, errors: list<array<string, string|null>>}
     */
    private function loadDocuments(string $sourcePath, string $signature, array $markdownFiles, bool $strict): array {
        /** @var array<string, DocumentDescriptor> $byRoute */
        $byRoute = [];
        /** @var array<string, DocumentDescriptor> $byKey */
        $byKey = [];
        $errors = [];

        $fail = function (ManualException $exception, string $relativePath, ?string $routePath) use (&$errors, $strict): void {
            if ($strict) {
                throw $exception;
            }

            report($exception);
            $errors[] = new DocumentError($relativePath, $routePath, $exception::class, $exception->getMessage());
        };

        foreach ($markdownFiles as $file) {
            $relativePath = $this->relativePath($file);

            try {
                $document = $this->readDocument($file, $relativePath);
                $this->guardDocument($document, $byRoute, $byKey);
            } catch (ManualException $exception) {
                $fail($exception, $relativePath, $this->defaultRoutePath($relativePath));

                continue;
            }

            $byRoute[$document->routePath] = $document;

            if ($document->key !== null) {
                $byKey[$document->key] = $document;
            }
        }

        $lookup = ManualManifest::fromDocuments($sourcePath, $signature, array_values($byRoute));
        $documents = [];

        foreach ($lookup->documents as $document) {
            try {
                $documents[] = $this->resolveContent($document, $lookup)->toArray();
            } catch (ManualException $exception) {
                $fail($exception, $document->relativePath, $document->routePath);
            }
        }

        return [
            'documents' => $documents,
            'errors' => array_map(fn(DocumentError $error): array => $error->toArray(), $errors),
        ];
    }

    private function readDocument(SplFileInfo $file, string $relativePath): DocumentDescriptor {
        if (! $file->isReadable()) {
            throw new UnreadableDocumentException(sprintf('The document "%s" is not readable.', $relativePath));
        }

        $parsed = $this->frontMatterParser->parse(
            $this->toUtf8($this->files->get($file->getPathname())),
            $relativePath,
        );
        $attributes = $parsed->attributes;
        [$directorySegments, $basename, $isIndex] = $this->pathResolver->sourcePathParts($relativePath);
        $description = trim($attributes['description'] ?? '');

        return new DocumentDescriptor(
            absolutePath: $file->getPathname(),
            relativePath: $relativePath,
            directorySegments: $directorySegments,
            basename: $basename,
            routePath: $this->resolveRoutePath($relativePath, $attributes),
            key: $attributes['key'] ?? null,
            isIndex: $isIndex,
            title: trim($attributes['title'] ?? ''),
            description: $description === '' ? null : $description,
            hidden: $attributes['hidden'] ?? false,
            order: $attributes['order'] ?? null,
            frontMatter: $attributes,
            headings: [],
            markdown: $parsed->body,
            plainText: '',
            fileMtime: (int) $file->getMTime(),
        );
    }

    /**
     * Resolves the Markdown helpers and everything derived from the final content.
     */
    private function resolveContent(DocumentDescriptor $document, ManualManifest $lookup): DocumentDescriptor {
        $markdown = $this->markdownHelperResolver->resolve($document->markdown, $lookup, $document->relativePath);
        // Parsing is the slow part of a scan. Kept by content, so saving a page only parses that page.
        $metadata = $this->cache->remember(
            $this->cache->key('metadata', $markdown, $this->markdownSettings()),
            function () use ($markdown): array {
                ['headings' => $headings, 'plainText' => $plainText] = $this->contentMetadataExtractor->extract($markdown);

                return [
                    'headings' => array_map(fn(Heading $heading): array => $heading->jsonSerialize(), $headings),
                    'plainText' => $plainText,
                ];
            },
        );
        $headings = array_map(fn(array $heading): Heading => new Heading(...$heading), $metadata['headings']);
        $title = $document->title;

        foreach ($headings as $heading) {
            if ($title !== '') {
                break;
            }

            if ($heading->level === 1) {
                $title = $heading->text;
            }
        }

        return $document->with([
            'title' => $title === '' ? $document->fallbackLabel() : $title,
            'headings' => $headings,
            'markdown' => $markdown,
            'plainText' => $metadata['plainText'],
        ]);
    }

    private function markdownSettings(): string {
        return (string) json_encode($this->config->get('manual.markdown'), JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /**
     * @param  array<string, DocumentDescriptor>  $byRoute
     * @param  array<string, DocumentDescriptor>  $byKey
     */
    private function guardDocument(DocumentDescriptor $document, array $byRoute, array $byKey): void {
        $reservedPath = (bool) $this->config->get('manual.search.enabled', true)
            ? trim((string) $this->config->get('manual.search.endpoint', '_manual/search.json'), '/')
            : '';

        if ($reservedPath !== '' && $document->routePath === $reservedPath) {
            throw new ReservedRouteException(sprintf(
                'The document "%s" resolves to the reserved search route "%s".',
                $document->relativePath,
                $reservedPath,
            ));
        }

        // Laravel takes them for missing route parameters, which would break every page with a link to this one.
        if (preg_match('/\{.*?\}/', $document->routePath) === 1) {
            throw new InvalidFrontMatterException(sprintf(
                'The URL "%s" of "%s" cannot contain braces. Rename the file or its folder, or set "url".',
                $document->routePath,
                $document->relativePath,
            ));
        }

        if (isset($byRoute[$document->routePath])) {
            throw new DuplicateRouteException(sprintf(
                'Duplicate manual route "%s" for "%s" and "%s".',
                $document->routePath === '' ? '/' : $document->routePath,
                $byRoute[$document->routePath]->relativePath,
                $document->relativePath,
            ));
        }

        if ($document->key !== null && isset($byKey[$document->key])) {
            throw new DuplicateRouteNameException(sprintf(
                'Duplicate manual key "%s" for "%s" and "%s".',
                $document->key,
                $byKey[$document->key]->relativePath,
                $document->relativePath,
            ));
        }
    }

    /**
     * Editors on Windows may add a byte order mark or save in a legacy encoding.
     */
    private function toUtf8(string $contents): string {
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        foreach (["\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE'] as $mark => $encoding) {
            if (str_starts_with($contents, $mark)) {
                return mb_convert_encoding(substr($contents, 2), 'UTF-8', $encoding);
            }
        }

        return mb_check_encoding($contents, 'UTF-8')
            ? $contents
            : mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function resolveRoutePath(string $relativePath, array $attributes): string {
        if (array_key_exists('url', $attributes)) {
            $url = ManualPathResolver::normalizeRoutePath($attributes['url']);

            if ($url === '') {
                throw new InvalidFrontMatterException(sprintf(
                    'The "url" front matter for "%s" cannot be empty or resolve to the root path. Use the source root index.md instead.',
                    $relativePath,
                ));
            }

            return $url;
        }

        $defaultRoute = $this->defaultRoutePath($relativePath);

        if (! array_key_exists('slug', $attributes)) {
            return $defaultRoute;
        }

        $slug = trim($attributes['slug'], " \t/");

        if ($slug === '' || $slug === '.' || $slug === '..') {
            throw new InvalidFrontMatterException(sprintf('The "slug" front matter for "%s" cannot be empty.', $relativePath));
        }

        if (str_contains($slug, '/') || str_contains($slug, '\\')) {
            throw new InvalidFrontMatterException(sprintf(
                'The "slug" front matter for "%s" cannot contain path separators ("/"). Use "url" to override the full path.',
                $relativePath,
            ));
        }

        $parent = str_contains($defaultRoute, '/') ? dirname($defaultRoute) . '/' : '';

        return $parent . $slug;
    }

    private function defaultRoutePath(string $relativePath): string {
        [$directorySegments, $basename, $isIndex] = $this->pathResolver->sourcePathParts($relativePath);

        return implode('/', $isIndex ? $directorySegments : [...$directorySegments, $basename]);
    }

    /**
     * @param  list<SplFileInfo>  $markdownFiles
     */
    private function signature(string $sourcePath, array $markdownFiles): string {
        $parts = [
            $sourcePath,
            (string) (int) $this->config->get('manual.search.enabled', true),
            trim((string) $this->config->get('manual.search.endpoint', '_manual/search.json'), '/'),
            $this->markdownHelperResolver->cacheFingerprint(),
            ManualText::locale(),
            $this->markdownSettings(),
        ];

        foreach ($markdownFiles as $file) {
            $parts[] = [$this->relativePath($file), $this->fileVersion($file)];
        }

        return sha1(serialize($parts));
    }

    /**
     * Modification times have a resolution of one second, so a file that has just been saved is
     * also identified by its contents. Otherwise a second save of the same size would go unnoticed.
     */
    private function fileVersion(SplFileInfo $file): string {
        $readable = $file->isReadable();
        $justSaved = $readable && time() - $file->getMTime() < 2;

        return implode('-', [
            $file->getMTime(),
            $file->getSize(),
            (int) $readable,
            $justSaved ? hash_file('xxh128', $file->getPathname()) : '',
        ]);
    }

    private function relativePath(SplFileInfo $file): string {
        return trim(str_replace('\\', '/', $file->getRelativePathname()), '/');
    }
}
