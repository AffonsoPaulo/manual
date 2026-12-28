<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Data;

use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\NumberedName;
use Closure;
use Normalizer;

final readonly class ManualManifest {
    /**
     * @param  list<DocumentDescriptor>  $documents
     * @param  array<string, DocumentDescriptor>  $documentsByRoute
     * @param  array<string, DocumentDescriptor>  $documentsByKey
     * @param  array<string, DocumentDescriptor>  $documentsByRelativePath
     * @param  array<string, DocumentDescriptor>  $documentsByLooseName
     * @param  array<string, DocumentDescriptor>  $directoryIndexDocuments
     * @param  list<DocumentDescriptor>  $visibleDocuments
     * @param  array<string, int>  $visiblePositions
     * @param  list<DocumentError>  $errors
     * @param  array<string, list<string>|false>  $rules
     * @param  array<string, true>  $denied
     */
    private function __construct(
        public string $sourcePath,
        public string $signature,
        public array $documents,
        public array $documentsByRoute,
        public array $documentsByKey,
        public array $documentsByRelativePath,
        private array $documentsByLooseName,
        public array $directoryIndexDocuments,
        public NavigationNode $navigationRoot,
        public array $visibleDocuments,
        public array $visiblePositions,
        public array $errors,
        /** Pages that only other languages have, or null when there are none. Links may lead to them. */
        public ?self $others,
        /** Middleware by section and by page, or false when it could not be read. See ruleKey(). */
        public array $rules,
        /** Pages that the current reader cannot open, by relative path. They are in no list, but links to them still work. */
        public array $denied,
    ) {
    }

    /**
     * @param  list<DocumentDescriptor>  $documents
     * @param  list<DocumentError>  $errors
     * @param  list<DocumentDescriptor>  $others
     * @param  array<string, list<string>|false>  $rules
     * @param  array<string, true>  $denied
     */
    public static function fromDocuments(
        string $sourcePath,
        string $signature,
        array $documents,
        array $errors = [],
        array $others = [],
        array $rules = [],
        array $denied = [],
    ): self {
        $root = new NavigationNode('', '');
        $byRoute = [];
        $byKey = [];
        $byRelativePath = [];
        $byLooseName = [];
        $directoryIndexes = [];

        foreach ($documents as $document) {
            // The pages of the other languages come in order of preference, and the first one is the one that opens.
            $byRoute[$document->routePath] ??= $document;
            $byRelativePath[$document->relativePath] ??= $document;
            $byLooseName[self::looseName($document->relativePath)] ??= $document;

            if ($document->key !== null) {
                $byKey[$document->key] ??= $document;
            }

            if (isset($denied[$document->relativePath])) {
                $document = $document->with(['hidden' => true]);
            }

            if ($document->isIndex) {
                $directoryIndexes[$document->sourceDirectoryPath()] = $document;
            }

            $root->attach($document);
        }

        $visible = $root->visibleDocuments();

        return new self(
            sourcePath: $sourcePath,
            signature: $signature,
            documents: $documents,
            documentsByRoute: $byRoute,
            documentsByKey: $byKey,
            documentsByRelativePath: $byRelativePath,
            documentsByLooseName: $byLooseName,
            directoryIndexDocuments: $directoryIndexes,
            navigationRoot: $root,
            visibleDocuments: $visible,
            visiblePositions: array_flip(array_map(
                fn(DocumentDescriptor $document): string => $document->relativePath,
                $visible,
            )),
            errors: $errors,
            others: $others === [] ? null : self::fromDocuments($sourcePath, $signature, $others, rules: $rules, denied: $denied),
            rules: $rules,
            denied: $denied,
        );
    }

    /**
     * @param  Closure(string): string  $transform
     */
    public function mapText(Closure $transform): self {
        $documents = array_map(
            fn(DocumentDescriptor $document): DocumentDescriptor => $document->mapText($transform),
            $this->documents,
        );

        return $documents === $this->documents
            ? $this
            : self::fromDocuments($this->sourcePath, $this->signature, $documents, $this->errors, $this->others->documents ?? [], $this->rules, $this->denied);
    }

    /**
     * @param  array<string, true>  $denied  By relative path.
     */
    public function without(array $denied): self {
        return $denied === $this->denied
            ? $this
            : self::fromDocuments($this->sourcePath, $this->signature, $this->documents, $this->errors, $this->others->documents ?? [], $this->rules, $denied);
    }

    /**
     * The middleware of the folders that contain the page, from the outermost, and then its own.
     *
     * @return list<string>|false
     */
    public function middlewareOf(string $relativePath): array|false {
        $folders = explode('/', $relativePath);
        array_pop($folders);
        $keys = [self::ruleKey('index.md')];

        foreach ($folders as $position => $folder) {
            $keys[] = self::ruleKey(implode('/', array_slice($folders, 0, $position + 1)) . '/index.md');
        }

        $keys[] = self::ruleKey($relativePath);
        $middleware = [];

        foreach (array_unique($keys) as $key) {
            $rule = $this->rules[$key] ?? [];

            if ($rule === false) {
                return false;
            }

            array_push($middleware, ...$rule);
        }

        return array_values(array_unique($middleware));
    }

    /**
     * The rule of a section is the one of its index.md. The same file in another language has the same key, whatever
     * the case of the letters.
     */
    public static function ruleKey(string $relativePath): string {
        return mb_strtolower(self::looseName($relativePath));
    }

    public function documentForRoute(string $routePath): ?DocumentDescriptor {
        return $this->documentsByRoute[$routePath] ?? null;
    }

    public function documentForPublicPath(string $routePath): ?DocumentDescriptor {
        $routePath = Normalizer::normalize($routePath) ?: $routePath;

        return $this->documentForRoute($routePath) ?? $this->others?->documentForRoute($routePath);
    }

    public function documentForKey(string $key): ?DocumentDescriptor {
        return $this->documentsByKey[$key] ?? $this->others?->documentForKey($key);
    }

    public function documentForRelativePath(string $relativePath): ?DocumentDescriptor {
        return $this->documentsByRelativePath[$relativePath]
            ?? $this->documentsByLooseName[self::looseName($relativePath)]
            ?? null;
    }

    /**
     * Without position numbers, so links survive a new order. The same accent can also be written
     * in two ways, and macOS often uses the other one in file names.
     */
    public static function looseName(string $relativePath): string {
        // Without the extension, which would be the name of "404.md" after its number.
        $extension = preg_match('/\.md$/i', $relativePath, $matches) ? $matches[0] : '';

        return Normalizer::normalize(implode('/', array_map(
            NumberedName::without(...),
            explode('/', substr($relativePath, 0, strlen($relativePath) - strlen($extension))),
        ))) . $extension;
    }

    /**
     * The page that had this address before, in this language or in another one. The old address of a section is also
     * the one of what is inside it.
     */
    public function documentMovedFrom(string $routePath): ?DocumentDescriptor {
        $moved = [];

        foreach ([...$this->documents, ...$this->others->documents ?? []] as $document) {
            foreach ($document->redirectFrom as $address) {
                $moved[$address][] = $document;
            }
        }

        return $moved === [] ? null : $this->movedFrom($routePath, $moved);
    }

    /**
     * @param  array<string, list<DocumentDescriptor>>  $moved  Pages by old address. A page may move more than once, but each
     *                                                          section leads to its new address only once: a folder moved
     *                                                          into itself would give longer addresses forever.
     */
    private function movedFrom(string $routePath, array &$moved): ?DocumentDescriptor {
        $folder = (string) preg_replace('~/index$~D', '', $routePath);
        $page = $moved[$routePath][0] ?? $moved[$folder][0] ?? null;

        if ($page !== null) {
            return $page;
        }

        $routePath = $folder;

        // From the closest section to the farthest one.
        while (($end = strrpos($folder, '/')) !== false) {
            $folder = substr($folder, 0, $end);
            $sections = array_filter($moved[$folder] ?? [], fn(DocumentDescriptor $document): bool => $document->isIndex);
            unset($moved[$folder]);

            foreach ($sections as $document) {
                // The "slug" of a section changes only its own page.
                foreach (array_unique([$document->routePath, ManualPathResolver::routePathOf($document->relativePath)]) as $section) {
                    $address = ltrim($section . substr($routePath, $end), '/');
                    $page = $this->documentForPublicPath($address) ?? $this->movedFrom($address, $moved);

                    if ($page !== null) {
                        return $page;
                    }
                }
            }
        }

        return null;
    }

    public function errorForRoute(string $routePath): ?DocumentError {
        foreach ($this->errors as $error) {
            if ($error->routePath === $routePath) {
                return $error;
            }
        }

        return null;
    }

    public function previousVisibleDocument(DocumentDescriptor $document): ?DocumentDescriptor {
        $position = $this->visiblePositions[$document->relativePath] ?? null;

        return $position === null ? null : ($this->visibleDocuments[$position - 1] ?? null);
    }

    public function nextVisibleDocument(DocumentDescriptor $document): ?DocumentDescriptor {
        $position = $this->visiblePositions[$document->relativePath] ?? null;

        return $position === null ? null : ($this->visibleDocuments[$position + 1] ?? null);
    }
}
