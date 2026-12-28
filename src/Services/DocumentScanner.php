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
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Support\ManualText;
use ServeraCloud\Manual\Support\NumberedName;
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
     * Invalid documents are reported, left out of the manual and listed in the manifest errors.
     */
    public function scanPortable(): ManualManifest {
        $sourcePath = $this->sourcePath();

        if (! $this->files->isDirectory($sourcePath)) {
            return ManualManifest::fromDocuments($sourcePath, sha1($sourcePath . '|empty'), []);
        }

        $markdownFiles = $this->markdownFiles($sourcePath);
        // Links can lead to pages that only other languages have.
        $otherFiles = array_map(
            fn(?string $language): array => $this->markdownFiles($this->pathResolver->languagePath($language)),
            array_slice(ManualLanguages::byPreference(), 1),
        );
        $signature = $this->signature($sourcePath, $markdownFiles, $otherFiles);
        $payload = $this->cache->remember(
            $this->cache->key('manifest', $signature),
            fn(): array => $this->loadDocuments($sourcePath, $signature, $markdownFiles, array_merge(...$otherFiles)),
        );

        return ManualManifest::fromDocuments(
            $sourcePath,
            $signature,
            array_map(DocumentDescriptor::fromArray(...), $payload['documents']),
            array_map(DocumentError::fromArray(...), $payload['errors']),
            array_map(DocumentDescriptor::fromArray(...), $payload['others']),
            $payload['rules'],
        );
    }

    /**
     * @return list<SplFileInfo>
     */
    private function markdownFiles(string $folder): array {
        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        $markdownFiles = array_filter(
            $this->files->allFiles($folder),
            fn(SplFileInfo $file): bool => strtolower($file->getExtension()) === 'md',
        );

        usort($markdownFiles, fn(SplFileInfo $left, SplFileInfo $right): int => strcmp(
            $this->relativePath($left),
            $this->relativePath($right),
        ));

        return $markdownFiles;
    }

    public function localize(ManualManifest $manifest): ManualManifest {
        return $manifest->mapText($this->portableUrls->expand(...));
    }

    public function sourcePath(): string {
        return $this->pathResolver->sourcePath();
    }

    /**
     * @param  list<SplFileInfo>  $markdownFiles
     * @param  list<SplFileInfo>  $otherFiles  Files of the other languages.
     * @return array{documents: list<array<string, mixed>>, errors: list<array<string, string|null>>, others: list<array<string, mixed>>, rules: array<string, list<string>|false>}
     */
    private function loadDocuments(string $sourcePath, string $signature, array $markdownFiles, array $otherFiles): array {
        /** @var array<string, DocumentDescriptor> $byRoute */
        $byRoute = [];
        /** @var array<string, DocumentDescriptor> $byKey */
        $byKey = [];
        $errors = [];

        $fail = function (ManualException $exception, string $relativePath, ?string $routePath) use (&$errors): void {
            report($exception);
            $errors[] = new DocumentError($relativePath, $routePath, $exception::class, $exception->getMessage());
        };

        $rules = $this->rules([...$markdownFiles, ...$otherFiles]);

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

        $own = ManualManifest::fromDocuments($sourcePath, $signature, array_values($byRoute), $errors);
        $others = $this->documentsOnlyIn($otherFiles, $own);
        $lookup = ManualManifest::fromDocuments($sourcePath, $signature, $own->documents, others: $others);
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
            'others' => array_map(fn(DocumentDescriptor $document): array => $document->toArray(), $others),
            'rules' => $rules,
        ];
    }

    /**
     * The middleware of each file. It protects the same page in every language, so a translation that forgets
     * it is not an open door. Neither is a file with an error, which would otherwise lose the rule it has.
     *
     * @param  list<SplFileInfo>  $files
     * @return array<string, list<string>|false>
     */
    private function rules(array $files): array {
        $rules = [];

        foreach ($files as $file) {
            $key = ManualManifest::ruleKey($this->relativePath($file));
            $contents = $file->isReadable() ? $this->toUtf8($this->files->get($file->getPathname())) : null;

            if ($contents !== null && stripos($contents, 'middleware') === false) {
                continue;
            }

            try {
                $rule = $contents === null ? false : $this->frontMatterParser->parse($contents, $key)->attributes['middleware'] ?? [];
            } catch (ManualException) {
                $rule = false;
            }

            $known = $rules[$key] ?? [];
            $rules[$key] = $rule === false || $known === false ? false : array_values(array_unique([...$known, ...$rule]));
        }

        return array_filter($rules, fn(array|false $rule): bool => $rule !== []);
    }

    /**
     * Pages of the other languages that a link would not find in this one, without their content.
     *
     * @param  list<SplFileInfo>  $files
     * @return list<DocumentDescriptor>
     */
    private function documentsOnlyIn(array $files, ManualManifest $own): array {
        $documents = [];

        foreach ($files as $file) {
            try {
                $document = $this->readDocument($file, $this->relativePath($file));
            } catch (ManualException) {
                continue; // Reported in its own language.
            }

            // An invalid translation shows its error, not the page of another language.
            if ($own->errorForRoute($document->routePath) !== null) {
                continue;
            }

            if ($own->documentForRoute($document->routePath) === null
                || $own->documentForRelativePath($document->relativePath) === null
                || ($document->key !== null && $own->documentForKey($document->key) === null)) {
                $documents[] = $document->with([
                    'headings' => $this->metadata($document->markdown)['headings'],
                    'markdown' => '',
                ]);
            }
        }

        return $documents;
    }

    private function readDocument(SplFileInfo $file, string $relativePath): DocumentDescriptor {
        if (! $file->isReadable()) {
            throw new UnreadableDocumentException(sprintf('The document "%s" is not readable.', $relativePath));
        }

        $contents = $this->toUtf8($this->files->get($file->getPathname()));
        $parsed = $this->frontMatterParser->parse($contents, $relativePath);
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
            order: $attributes['order'] ?? NumberedName::position($isIndex ? (string) end($directorySegments) : $basename),
            frontMatter: $attributes,
            headings: [],
            markdown: $parsed->body,
            plainText: '',
            fileMtime: (int) $file->getMTime(),
            contentLine: 1 + substr_count(substr($contents, 0, strlen($contents) - strlen($parsed->body)), "\n"),
        );
    }

    /**
     * Resolves the Markdown helpers and everything derived from the final content.
     */
    private function resolveContent(DocumentDescriptor $document, ManualManifest $lookup): DocumentDescriptor {
        $markdown = $this->markdownHelperResolver->resolve($document->markdown, $lookup, $document->relativePath);
        ['headings' => $headings, 'plainText' => $plainText] = $this->metadata($markdown);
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
            'plainText' => $plainText,
        ]);
    }

    /**
     * Parsing is the slow part of a scan. Kept by content, so saving a page only parses that page.
     *
     * @return array{headings: list<Heading>, plainText: string}
     */
    private function metadata(string $markdown): array {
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

        return [
            'headings' => array_map(fn(array $heading): Heading => new Heading(...$heading), $metadata['headings']),
            'plainText' => $metadata['plainText'],
        ];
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

        return implode('/', array_map(
            NumberedName::without(...),
            $isIndex ? $directorySegments : [...$directorySegments, $basename],
        ));
    }

    /**
     * @param  list<SplFileInfo>  $markdownFiles
     * @param  list<list<SplFileInfo>>  $otherFiles  Files of each of the other languages.
     */
    private function signature(string $sourcePath, array $markdownFiles, array $otherFiles): string {
        $parts = [
            $sourcePath,
            (string) (int) $this->config->get('manual.search.enabled', true),
            trim((string) $this->config->get('manual.search.endpoint', '_manual/search.json'), '/'),
            $this->markdownHelperResolver->cacheFingerprint(),
            ManualText::get('home_title'), // Not the locale, which a visitor may be able to choose.
            $this->markdownSettings(),
        ];

        foreach ($markdownFiles as $file) {
            $parts[] = [$this->relativePath($file), $this->fileVersion($file)];
        }

        foreach ($otherFiles as $files) {
            $parts[] = array_map(fn(SplFileInfo $file): array => [$this->relativePath($file), $this->fileVersion($file)], $files);
        }

        return sha1(serialize($parts));
    }

    /**
     * Modification times have a resolution of one second, so a file that has just been saved is
     * also identified by its contents. Otherwise a second save of the same size would go unnoticed.
     */
    private function fileVersion(SplFileInfo $file): string {
        if (! $file->isFile()) {
            return 'missing'; // A link to a file that no longer exists.
        }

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
