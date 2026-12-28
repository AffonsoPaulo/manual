<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Content;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\DocumentError;
use AffonsoPaulo\Manual\Data\Heading;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Exceptions\DuplicateRouteException;
use AffonsoPaulo\Manual\Exceptions\DuplicateRouteNameException;
use AffonsoPaulo\Manual\Exceptions\InvalidFrontMatterException;
use AffonsoPaulo\Manual\Exceptions\InvalidIncludeException;
use AffonsoPaulo\Manual\Exceptions\ManualException;
use AffonsoPaulo\Manual\Exceptions\ReservedRouteException;
use AffonsoPaulo\Manual\Exceptions\UnreadableDocumentException;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\Files\SharedFolders;
use AffonsoPaulo\Manual\Services\ManualCache;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Services\PortableUrls;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Support\NumberedName;
use AffonsoPaulo\Manual\Support\RealPath;
use AffonsoPaulo\Manual\Support\Suggestion;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Sleep;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

final class DocumentScanner {
    private const int MAX_BYTES = 1_000_000;

    /** Each "*", "_" and "[" takes about 1 KB of memory while the page is read. */
    private const int MAX_MARKS = 50_000;

    /** Each line takes about as much, however short. */
    private const int MAX_LINES = 50_000;

    public function __construct(
        private readonly Filesystem $files,
        private readonly ConfigRepository $config,
        private readonly ManualPathResolver $pathResolver,
        private readonly FrontMatterParser $frontMatterParser,
        private readonly ContentMetadataExtractor $contentMetadataExtractor,
        private readonly IncludeResolver $includeResolver,
        private readonly MarkdownHelperResolver $markdownHelperResolver,
        private readonly ManualCache $cache,
        private readonly PortableUrls $portableUrls,
        private readonly SharedFolders $folders,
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

        // With pages in the other languages only, their links and rules still count.
        if (array_filter(ManualLanguages::byPreference(), fn(?string $language): bool => $this->files->isDirectory($this->pathResolver->languagePath($language))) === []) {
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
            fn(): array => $this->cache->together(fn(): array => $this->loadDocuments($sourcePath, $signature, $markdownFiles, array_merge(...$otherFiles))),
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
     * The middleware of the whole manual, without looking at the rest of it.
     *
     * @return list<string>|false
     */
    public function middlewareOfTheManual(): array|false {
        $rootKey = ManualManifest::ruleKey('index.md');
        $files = [];

        foreach (ManualLanguages::byPreference() as $language) {
            $folder = $this->pathResolver->languagePath($language);
            $found = $this->files->isDirectory($folder) ? Finder::create()->files()->ignoreUnreadableDirs()->depth(0)->name('/index\.md$/i')->in($folder) : [];

            foreach ($found as $file) {
                if (ManualManifest::ruleKey($this->relativePath($file)) === $rootKey) {
                    $files[] = $file;
                }
            }
        }

        return $this->rules($files)[$rootKey] ?? [];
    }

    /**
     * @return list<SplFileInfo>
     */
    private function markdownFiles(string $folder): array {
        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        $found = $this->withoutSharedFolders(Finder::create()->files()->ignoreUnreadableDirs()->name('/\.md$/i'))->in($folder);
        $markdownFiles = iterator_to_array($found, preserve_keys: false);

        usort($markdownFiles, fn(SplFileInfo $left, SplFileInfo $right): int => strcmp(
            $this->relativePath($left),
            $this->relativePath($right),
        ));

        return $markdownFiles;
    }

    /**
     * A folder named "screens" in the settings is only the one at the root, because a section may have the same name.
     */
    private function withoutSharedFolders(Finder $finder): Finder {
        $shared = [$this->pathResolver->mediaFolder(), $this->pathResolver->filesFolder(), IncludeResolver::FOLDER];

        return $finder->filter(
            fn(SplFileInfo $file): bool => ! $file->isDir()
                || (! in_array($this->relativePath($file), $shared, strict: true) && ! (str_starts_with($file->getFilename(), '_') && in_array($file->getFilename(), $shared, strict: true))),
            prune: true,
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
            $errors[] = new DocumentError(mb_scrub($relativePath), $routePath === null ? null : mb_scrub($routePath), $exception::class, $exception->getMessage());
        };

        $rules = $this->rules([...$markdownFiles, ...$otherFiles]);

        foreach ($this->unreadableFolders() as $folder => $isOwn) {
            // The rule of the section may be in there.
            $rules[ManualManifest::ruleKey($folder . '/index.md')] = false;

            if ($isOwn) {
                $fail(new UnreadableDocumentException(sprintf('The folder "%s" is not readable.', $folder)), $folder, ManualPathResolver::routePathOf($folder . '/index.md'));
            }
        }

        foreach ($markdownFiles as $file) {
            $relativePath = $this->relativePath($file);

            try {
                $document = $this->readDocument($file, $relativePath);

                if ($this->isLeftOut($document->frontMatter)) {
                    continue;
                }

                $this->guardDocument($document, $byRoute, $byKey);
            } catch (ManualException $exception) {
                // Another page, or a file, is the one that opens there.
                $isTaken = $exception instanceof DuplicateRouteException || $exception instanceof ReservedRouteException;
                $fail($exception, $relativePath, $isTaken ? ManualPathResolver::routePathOf($relativePath) : $this->addressesOf($file, $relativePath)[0]);

                continue;
            }

            $byRoute[$document->routePath] = $document;

            if ($document->key !== null) {
                $byKey[$document->key] = $document;
            }
        }

        $rules = $this->shareRules($rules, [...$markdownFiles, ...$otherFiles]);
        $translations = $this->readTranslations($otherFiles);
        $own = ManualManifest::fromDocuments($sourcePath, $signature, $this->shareOldAddresses(array_values($byRoute), $translations), $errors);
        $others = $this->documentsOnlyIn($translations, $own);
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
     * @return array<string, bool>  By relative path: whether the folder is in the current language.
     */
    private function unreadableFolders(): array {
        $folders = [];

        foreach (ManualLanguages::byPreference() as $position => $language) {
            $path = $this->pathResolver->languagePath($language);

            if (! $this->files->isDirectory($path)) {
                continue;
            }

            foreach ($this->withoutSharedFolders(Finder::create()->directories()->ignoreUnreadableDirs())->in($path) as $folder) {
                if (! $folder->isReadable()) {
                    $folders[$this->relativePath($folder)] ??= $position === 0;
                }
            }
        }

        return $folders;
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

            try {
                $contents = $this->contents($file, $key);

                // Without settings, only a "middleware" out of place matters. What the settings have is up to the parser,
                // which also knows the name with typing mistakes.
                if (! str_contains($contents, '---') && stripos($contents, 'middleware') === false) {
                    continue;
                }

                $rule = $this->frontMatterParser->parse($contents, $key)->attributes['middleware'] ?? [];
            } catch (ManualException) {
                $rule = false;
            }

            $rules[$key] = $this->addRules($rules[$key] ?? [], $rule);
        }

        return array_filter($rules, fn(array|false $rule): bool => $rule !== []);
    }

    /**
     * A translation may have another file name and the same address. Each one gets the rules of all of them.
     * One of these files may be the page of a section, or have a third address, so it goes on until nothing changes.
     *
     * @param  array<string, list<string>|false>  $rules
     * @param  list<SplFileInfo>  $files
     * @return array<string, list<string>|false>
     */
    private function shareRules(array $rules, array $files): array {
        if ($rules === [] || count(ManualLanguages::all()) < 2) {
            return $rules;
        }

        $pages = [];

        foreach ($files as $file) {
            $relativePath = $this->relativePath($file);

            foreach ($this->addressesOf($file, $relativePath) as $address) {
                $pages[mb_strtolower($address)][ManualManifest::ruleKey($relativePath)] = $relativePath;
            }
        }

        $pages = array_filter($pages, fn(array $same): bool => count($same) > 1);

        do {
            $before = $rules;
            $known = ManualManifest::fromDocuments('', '', [], rules: $before);

            foreach ($pages as $same) {
                $shared = array_reduce($same, fn(array|false $all, string $path): array|false => $this->addRules($all, $known->middlewareOf($path)), []);

                foreach (array_keys($same) as $key) {
                    $rules[$key] = $this->addRules($rules[$key] ?? [], $shared);
                }
            }

            $rules = array_filter($rules, fn(array|false $rule): bool => $rule !== []);
        } while ($rules !== $before);

        return $rules;
    }

    /**
     * @param  list<string>|false  $rule
     * @param  list<string>|false  $other
     * @return list<string>|false
     */
    private function addRules(array|false $rule, array|false $other): array|false {
        return $rule === false || $other === false ? false : array_values(array_unique([...$rule, ...$other]));
    }

    /**
     * @param  list<SplFileInfo>  $files  Files of the other languages.
     * @return list<DocumentDescriptor>
     */
    private function readTranslations(array $files): array {
        $documents = [];

        foreach ($files as $file) {
            try {
                $document = $this->readDocument($file, $this->relativePath($file));
            } catch (ManualException) {
                continue; // Reported in its own language.
            }

            if (! $this->isLeftOut($document->frontMatter)) {
                $documents[] = $document;
            }
        }

        return $documents;
    }

    /**
     * A "redirect_from" in one language is enough for the same page in all of them.
     *
     * @param  list<DocumentDescriptor>  $documents
     * @param  list<DocumentDescriptor>  $translations
     * @return list<DocumentDescriptor>
     */
    private function shareOldAddresses(array $documents, array $translations): array {
        $addresses = [];

        foreach ($translations as $document) {
            $page = ManualManifest::ruleKey($document->relativePath);
            $addresses[$page] = [...$addresses[$page] ?? [], ...$document->redirectFrom];
        }

        return array_map(function (DocumentDescriptor $document) use ($addresses): DocumentDescriptor {
            $shared = $addresses[ManualManifest::ruleKey($document->relativePath)] ?? [];

            return $shared === [] ? $document : $document->with(['redirectFrom' => array_values(array_unique([...$document->redirectFrom, ...$shared]))]);
        }, $documents);
    }

    /**
     * Pages of the other languages that a link would not find in this one, without their content.
     *
     * @param  list<DocumentDescriptor>  $translations
     * @return list<DocumentDescriptor>
     */
    private function documentsOnlyIn(array $translations, ManualManifest $own): array {
        $documents = [];

        foreach ($translations as $document) {
            // An invalid translation shows its error, not the page of another language.
            if ($own->errorForRoute($document->routePath) !== null) {
                continue;
            }

            if ($own->documentForRoute($document->routePath) === null
                || $own->documentForRelativePath($document->relativePath) === null
                || ($document->key !== null && $own->documentForKey($document->key) === null)) {
                $headings = $this->metadata($document->markdown)['headings'];
                $documents[] = $document->with([
                    'title' => $this->title($document, $headings),
                    'headings' => $headings,
                    'markdown' => '',
                ]);
            }
        }

        return $documents;
    }

    /**
     * A draft is for who writes the manual. Its "middleware" still counts, because it may be the one of a section.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function isLeftOut(array $attributes): bool {
        return ($attributes['draft'] ?? false) === true && ! (bool) $this->config->get('app.debug', false);
    }

    /**
     * A symbolic link, of the file or of a folder, could show any file of the server. And running out of memory here
     * would take the whole manual down.
     */
    private function contents(SplFileInfo $file, string $relativePath): string {
        if (! $file->isReadable()) {
            throw new UnreadableDocumentException(sprintf('The document "%s" is not readable.', $relativePath));
        }

        if (! $this->isInsideTheManual($file)) {
            throw new UnreadableDocumentException(sprintf('The document "%s" is a link to a file outside the manual.', $relativePath));
        }

        // Checked before reading it, and again after: some encodings take less space than UTF-8.
        $contents = $file->getSize() > self::MAX_BYTES ? null : $this->readable($this->files->get($file->getPathname()));

        if ($contents === null || $this->isTooLong($contents)) {
            throw $this->tooLong($relativePath);
        }

        return $contents;
    }

    private function isInsideTheManual(SplFileInfo $file): bool {
        $root = RealPath::of($this->pathResolver->rootPath());

        return $root !== null && str_starts_with((string) RealPath::of($file->getPathname()), $root . DIRECTORY_SEPARATOR);
    }

    private function isTooLong(string $contents): bool {
        return strlen($contents) > self::MAX_BYTES
            || max(substr_count($contents, "\n"), substr_count($contents, "\r")) > self::MAX_LINES
            || strlen($contents) - strlen(str_replace(['*', '_', '['], '', $contents)) > self::MAX_MARKS;
    }

    private function tooLong(string $relativePath): UnreadableDocumentException {
        return new UnreadableDocumentException(sprintf('The document "%s" is too long. Split it into smaller pages.', $relativePath));
    }

    private function readDocument(SplFileInfo $file, string $relativePath): DocumentDescriptor {
        if (! mb_check_encoding($relativePath, 'UTF-8')) {
            throw new UnreadableDocumentException(sprintf('The name of the document "%s" is not valid UTF-8. Rename the file.', mb_scrub($relativePath)));
        }

        $contents = $this->contents($file, $relativePath);
        $parsed = $this->frontMatterParser->parse($contents, $relativePath);
        $attributes = $parsed->attributes;
        [$directorySegments, $basename, $isIndex] = ManualPathResolver::sourcePathParts($relativePath);
        $description = trim($attributes['description'] ?? '');
        $size = strlen($contents);
        $texts = [];
        // A draft may still miss the files that it includes, and nobody will read it.
        [$markdown, $includes] = $this->isLeftOut($attributes) ? [$parsed->body, []] : $this->includeResolver->resolve($parsed->body, $relativePath, function (string $path, int $indent) use ($file, $relativePath, &$size, &$texts): string {
            $text = $texts[$path] ??= $this->includedText($file, $path, $relativePath);
            $size += strlen($text) + $indent * (substr_count($text, "\n") + 3);

            // Each file is small enough on its own, but the same one can be included many times.
            return $size > self::MAX_BYTES ? throw $this->tooLong($relativePath) : $text;
        });

        if ($includes !== [] && $this->isTooLong($markdown)) {
            throw $this->tooLong($relativePath);
        }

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
            markdown: $markdown,
            plainText: '',
            fileMtime: (int) $file->getMTime(),
            contentLine: 1 + substr_count(substr($contents, 0, strlen($contents) - strlen($parsed->body)), "\n"),
            draft: $attributes['draft'] ?? false,
            redirectFrom: $attributes['redirect_from'] ?? [],
            includes: $includes,
        );
    }

    /**
     * The address of a page, or every one it may have when an error leaves room for doubt. Without the right one, its
     * rule would not reach the translations.
     *
     * @return non-empty-list<string>
     */
    private function addressesOf(SplFileInfo $file, string $relativePath): array {
        try {
            return [$this->resolveRoutePath($relativePath, $this->frontMatterParser->parse($this->contents($file, $relativePath), $relativePath)->attributes)];
        } catch (ManualException) {
            $written = $this->isInsideTheManual($file) ? $this->frontMatterParser->addresses($this->toUtf8((string) @file_get_contents($file->getPathname(), length: 20_000))) : [];
        }

        $addresses = [];

        foreach ($written as $attributes) {
            try {
                $addresses[] = $this->resolveRoutePath($relativePath, $attributes);
            } catch (ManualException) {
                continue; // Not an address.
            }
        }

        return [...$addresses, ManualPathResolver::routePathOf($relativePath)];
    }

    /**
     * The folder of the language of the page comes before the one that all of them share.
     */
    private function includedText(SplFileInfo $page, string $path, string $pagePath): string {
        $language = substr($page->getPathname(), 0, -strlen($page->getRelativePathname()) - 1);
        $name = IncludeResolver::FOLDER . '/' . $path;

        foreach ([$language, $this->pathResolver->rootPath()] as $folder) {
            if (! $this->folders->has($folder, IncludeResolver::FOLDER, $name)) {
                continue;
            }

            $parsed = $this->frontMatterParser->parse($this->contents(new SplFileInfo($folder . '/' . $name, dirname($name), $name), $name), $name);

            if (isset($parsed->attributes['middleware'])) {
                throw new InvalidIncludeException(sprintf('"%s" cannot have a "middleware". Restrict the pages that include it.', $name));
            }

            return str_replace(["\r\n", "\r"], "\n", $parsed->body);
        }

        $files = array_map(fn(SplFileInfo $file): string => $this->relativePath($file), $this->includedFiles());
        $suggestion = Suggestion::closestFile($path, $files);

        throw new InvalidIncludeException(sprintf('The file "%s", included in "%s", does not exist.', $name, $pagePath) . ltrim(Suggestion::sentence($suggestion), '.'));
    }

    /**
     * @return list<SplFileInfo>
     */
    private function includedFiles(): array {
        $languages = array_map($this->pathResolver->languagePath(...), ManualLanguages::byPreference());
        $files = [];

        foreach (array_unique([$this->pathResolver->rootPath(), ...$languages]) as $root) {
            $folder = $root . '/' . IncludeResolver::FOLDER;

            if (is_dir($folder) && is_readable($folder)) {
                array_push($files, ...iterator_to_array(Finder::create()->files()->ignoreUnreadableDirs()->name('/\.md$/i')->in($folder)->sortByName(), preserve_keys: false));
            }
        }

        return $files;
    }

    /**
     * Resolves the Markdown helpers and everything derived from the final content.
     */
    private function resolveContent(DocumentDescriptor $document, ManualManifest $lookup): DocumentDescriptor {
        $markdown = $this->markdownHelperResolver->resolve($document->markdown, $lookup, $document->relativePath);
        ['headings' => $headings, 'plainText' => $plainText] = $this->metadata($markdown);

        return $document->with([
            'title' => $this->title($document, $headings),
            'headings' => $headings,
            'markdown' => $markdown,
            'plainText' => $plainText,
        ]);
    }

    /**
     * @param  list<Heading>  $headings
     */
    private function title(DocumentDescriptor $document, array $headings): string {
        if ($document->title !== '') {
            return $document->title;
        }

        foreach ($headings as $heading) {
            if ($heading->level === 1 && $heading->text !== '') {
                return $heading->text;
            }
        }

        return $document->fallbackLabel();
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

        if ($this->isFileAddress($document->routePath)) {
            throw new ReservedRouteException(sprintf(
                'The document "%s" resolves to "%s", an address reserved for the files of the manual.',
                $document->relativePath,
                $document->routePath,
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
                'Duplicate manual key "%s" for "%s" and "%s". Two pages cannot have the same one: take it out of the copy.',
                $document->key,
                $byKey[$document->key]->relativePath,
                $document->relativePath,
            ));
        }
    }

    /**
     * Addresses of the images and of the styles and scripts, where a page would never open.
     */
    private function isFileAddress(string $routePath): bool {
        if (preg_match('~^_manual/(?:assets/[^/]+|manifest\.webmanifest)$~', $routePath) === 1) {
            return true;
        }

        if ((bool) $this->config->get('manual.files.enabled', true) && str_starts_with($routePath, $this->pathResolver->filesFolder() . '/')) {
            return true;
        }

        $extensions = array_map(strtolower(...), [...(array) $this->config->get('manual.media.extensions', MediaLocator::EXTENSIONS), 'vtt']);

        return (bool) $this->config->get('manual.media.enabled', true)
            && str_starts_with($routePath, $this->pathResolver->mediaFolder() . '/')
            && in_array(strtolower(pathinfo($routePath, PATHINFO_EXTENSION)), $extensions, strict: true);
    }

    /**
     * The settings of the same file in another language, also when it is a draft.
     *
     * @return array<string, mixed>
     */
    public function settingsInOtherLanguage(string $relativePath): array {
        foreach (array_diff(ManualLanguages::all(), [ManualLanguages::current()]) as $language) {
            $folder = $this->pathResolver->languagePath($language);

            if (! is_file($folder . '/' . $relativePath)) {
                continue;
            }

            try {
                return $this->frontMatterParser->parse($this->contents(new SplFileInfo($folder . '/' . $relativePath, dirname($relativePath), $relativePath), $relativePath), $relativePath)->attributes;
            } catch (ManualException) {
                continue;
            }
        }

        return [];
    }

    /**
     * In UTF-8 and with common spaces. Copied from Word or from a site, the one after "##" or "-" may be another character,
     * which Markdown does not read.
     */
    private function readable(string $contents): string {
        $contents = $this->toUtf8($contents);

        return preg_replace('/^((?:[ \t]*>)*[ \t]*(?:#{1,6}|[-*+]|\d{1,9}[.)]))(?:\xC2\xA0)+/m', '$1 ', $contents) ?? $contents;
    }

    /**
     * Editors on Windows may add a byte order mark or save in a legacy encoding.
     */
    private function toUtf8(string $contents): string {
        while (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        foreach (["\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE'] as $mark => $encoding) {
            if (str_starts_with($contents, $mark)) {
                return mb_convert_encoding(substr($contents, 2), 'UTF-8', $encoding);
            }
        }

        // The same encodings without the mark: every other byte is empty.
        foreach (['/\A(?:[^\0]\0){3}/' => 'UTF-16LE', '/\A(?:\0[^\0]){3}/' => 'UTF-16BE'] as $pattern => $encoding) {
            if (preg_match($pattern, $contents) === 1) {
                return mb_convert_encoding($contents, 'UTF-8', $encoding);
            }
        }

        if (mb_check_encoding($contents, 'UTF-8')) {
            return $contents;
        }

        // Accents that are right in UTF-8 mean that only a few bytes are damaged.
        return preg_match('/\xC3[\x80-\xBF]/', $contents) === 1
            ? mb_scrub($contents, 'UTF-8')
            : mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function resolveRoutePath(string $relativePath, array $attributes): string {
        if (array_key_exists('url', $attributes)) {
            if (preg_match('~^\s*https?://~i', $attributes['url']) === 1) {
                throw new InvalidFrontMatterException(sprintf('The "url" front matter for "%s" must be only the path of the page, such as "help/invoices".', $relativePath));
            }

            $url = ManualPathResolver::normalizeRoutePath(ManualUrl::withoutPrefix(trim($attributes['url'])));

            if ($url === '') {
                throw new InvalidFrontMatterException(sprintf(
                    'The "url" front matter for "%s" cannot be empty or resolve to the root path. Use the source root index.md instead.',
                    $relativePath,
                ));
            }

            return $url;
        }

        $defaultRoute = ManualPathResolver::routePathOf($relativePath);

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
            (string) (int) (bool) $this->config->get('app.debug', false),
            ManualText::get('home_title'), // Not the locale, which a visitor may be able to choose.
            $this->markdownSettings(),
            (string) json_encode([$this->config->get('manual.media'), $this->pathResolver->mediaFolder(), $this->config->get('manual.files'), $this->pathResolver->filesFolder()], JSON_PARTIAL_OUTPUT_ON_ERROR),
        ];

        foreach ($markdownFiles as $file) {
            $parts[] = [$this->relativePath($file), $this->fileVersion($file)];
        }

        foreach ($otherFiles as $files) {
            $parts[] = array_map(fn(SplFileInfo $file): array => [$this->relativePath($file), $this->fileVersion($file)], $files);
        }

        $parts[] = array_map(fn(SplFileInfo $file): array => [$file->getPathname(), $this->fileVersion($file)], $this->includedFiles());

        return sha1(serialize($parts));
    }

    /**
     * The pages prepared by "manual:build" are found later only when no file has just been saved. See fileVersion().
     */
    public function waitForSavedFiles(): void {
        $files = array_map(fn(?string $language): array => $this->markdownFiles($this->pathResolver->languagePath($language)), ManualLanguages::byPreference());
        $latest = max([0, ...array_map(fn(SplFileInfo $file): int => (int) $file->getMTime(), array_merge($this->includedFiles(), ...$files))]);

        $wait = $latest + 2 - time();

        if ($wait > 0 && $wait <= 2) {
            Sleep::for($wait)->seconds();
        }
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
