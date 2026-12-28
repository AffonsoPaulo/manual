<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

use Closure;
use Normalizer;
use ServeraCloud\Manual\Support\NumberedName;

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
    ) {
    }

    /**
     * @param  list<DocumentDescriptor>  $documents
     * @param  list<DocumentError>  $errors
     * @param  list<DocumentDescriptor>  $others
     */
    public static function fromDocuments(string $sourcePath, string $signature, array $documents, array $errors = [], array $others = []): self {
        $root = new NavigationNode('', '');
        $byRoute = [];
        $byKey = [];
        $byRelativePath = [];
        $byLooseName = [];
        $directoryIndexes = [];

        foreach ($documents as $document) {
            $byRoute[$document->routePath] = $document;
            $byRelativePath[$document->relativePath] = $document;
            $byLooseName[self::looseName($document->relativePath)] ??= $document;

            if ($document->key !== null) {
                $byKey[$document->key] = $document;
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
            others: $others === [] ? null : self::fromDocuments($sourcePath, $signature, $others),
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
            : self::fromDocuments($this->sourcePath, $this->signature, $documents, $this->errors, $this->others->documents ?? []);
    }

    public function documentForRoute(string $routePath): ?DocumentDescriptor {
        return $this->documentsByRoute[$routePath] ?? null;
    }

    public function documentForPublicPath(string $routePath): ?DocumentDescriptor {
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
    private static function looseName(string $relativePath): string {
        return (string) Normalizer::normalize(implode('/', array_map(
            NumberedName::without(...),
            explode('/', $relativePath),
        )));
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
