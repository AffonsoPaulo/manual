<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Closure;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use ServeraCloud\Manual\Data\BreadcrumbItem;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\DocumentError;
use ServeraCloud\Manual\Data\ManualManifest;
use ServeraCloud\Manual\Data\NavigationNode;
use ServeraCloud\Manual\Data\RenderedManualPage;
use ServeraCloud\Manual\Exceptions\DocumentNotFoundException;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Support\FileLabel;
use ServeraCloud\Manual\Support\ManualText;

final class ManualRepository {
    public function __construct(
        private readonly DocumentScanner $scanner,
        private readonly MarkdownRenderer $renderer,
        private readonly ManualCache $cache,
        private readonly SearchIndexer $searchIndexer,
        private readonly PortableUrls $portableUrls,
        private readonly ConfigRepository $config,
    ) {
    }

    public function page(string $routePath): RenderedManualPage {
        $portable = $this->scanner->scanPortable();
        $manifest = $this->scanner->localize($portable);
        $normalizedRoute = trim($routePath, '/');
        $document = $manifest->documentForRoute($normalizedRoute);
        $portableDocument = $portable->documentForRoute($normalizedRoute);

        if ($document === null || $portableDocument === null) {
            throw $manifest->errorForRoute($normalizedRoute)?->toException() ?? new DocumentNotFoundException(sprintf(
                'Manual document not found for route "%s".',
                $normalizedRoute === '' ? '/' : $normalizedRoute,
            ));
        }

        return new RenderedManualPage(
            document: $document,
            html: $this->portableUrls->expand($this->portableHtml($portableDocument, $portable)),
            navigation: $this->navigation($manifest, $document),
            breadcrumbs: $this->breadcrumbs($manifest, $document),
            previous: $this->linkPayload($manifest->previousVisibleDocument($document)),
            next: $this->linkPayload($manifest->nextVisibleDocument($document)),
            siteTitle: (string) $this->config->get('manual.site_title', 'Documentation'),
            searchEndpoint: $this->searchEndpointUrl(),
            children: $document->isIndex ? $this->sectionPages($manifest, $document) : [],
            editUrl: $this->editUrl($document),
            problems: $this->problems($manifest),
        );
    }

    /**
     * What the screens without a document need.
     *
     * @return array{siteTitle: string, navigation: list<array<string, mixed>>, searchEndpoint: string|null, problems: list<DocumentError>}
     */
    public function layout(): array {
        try {
            $manifest = $this->scanner->scan();
        } catch (ManualException) {
            $manifest = null; // Strict mode with an invalid document: there is nothing to navigate.
        }

        return [
            'siteTitle' => (string) $this->config->get('manual.site_title', 'Documentation'),
            'navigation' => $manifest === null ? [] : $this->navigation($manifest, null),
            'searchEndpoint' => ($manifest->visibleDocuments ?? []) === [] ? null : $this->searchEndpointUrl(),
            'problems' => $manifest === null ? [] : $this->problems($manifest),
        ];
    }

    /**
     * Where to send visitors of a manual without a root index.md.
     */
    public function firstPageUrl(): ?string {
        $document = $this->scanner->scan()->visibleDocuments[0] ?? null;

        return $document === null ? null : $this->documentUrl($document->routePath);
    }

    /**
     * Built on demand: everything it needs is already in the cached manifest.
     *
     * @return array{generated_at: string, documents: list<array<string, mixed>>}
     */
    public function searchIndex(): array {
        return $this->searchIndexer->build($this->scanner->scan(), $this->documentUrl(...));
    }

    /**
     * Validates every document and warms the cache.
     *
     * @return array{documents: int, visible_documents: int, cached_pages: int, search_documents: int, broken_links: array<string, list<string>>, missing_images: array<string, list<string>>, errors: list<DocumentError>}
     */
    public function build(): array {
        $manifest = $this->scanner->scanPortable(strict: false);
        $brokenLinks = [];
        $missingImages = [];
        $imagesEnabled = (bool) $this->config->get('manual.images.enabled', true);

        foreach ($manifest->documents as $document) {
            $this->portableHtml($document, $manifest);
            $brokenLinks[$document->relativePath] = $this->renderer->brokenLinks($document, $manifest);
            $missingImages[$document->relativePath] = $imagesEnabled ? $this->renderer->missingImages($document) : [];
        }

        $searchEnabled = (bool) $this->config->get('manual.search.enabled', true);

        return [
            'documents' => count($manifest->documents),
            'visible_documents' => count($manifest->visibleDocuments),
            'cached_pages' => $this->cache->enabled() ? count($manifest->documents) : 0,
            'search_documents' => $searchEnabled ? count($manifest->visibleDocuments) : 0,
            'broken_links' => array_filter($brokenLinks),
            'missing_images' => array_filter($missingImages),
            'errors' => $manifest->errors,
        ];
    }

    public function clear(): int {
        return $this->cache->clear();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function navigation(ManualManifest $manifest, ?DocumentDescriptor $current): array {
        $home = $manifest->navigationRoot->visibleIndex();

        return [
            ...($home === null ? [] : [$this->documentNavigationItem($home, $current)]),
            ...$this->sectionChildren($manifest->navigationRoot, $current),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sectionChildren(NavigationNode $node, ?DocumentDescriptor $current): array {
        return array_map(function (DocumentDescriptor|NavigationNode $entry) use ($current): array {
            if ($entry instanceof DocumentDescriptor) {
                return $this->documentNavigationItem($entry, $current);
            }

            $children = $this->sectionChildren($entry, $current);
            $expanded = $current !== null && str_starts_with($current->sourceDirectoryPath() . '/', $entry->path . '/');
            $index = $entry->visibleIndex();

            return $index !== null
                ? $this->documentNavigationItem($index, $current, $children, $expanded)
                : [
                    'label' => $entry->label(),
                    'url' => null,
                    'active' => false,
                    'expanded' => $expanded,
                    'children' => $children,
                ];
        }, $node->entries());
    }

    /**
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private function documentNavigationItem(
        DocumentDescriptor $document,
        ?DocumentDescriptor $current,
        array $children = [],
        bool $expanded = false,
    ): array {
        return [
            'label' => $document->title,
            'url' => $this->documentUrl($document->routePath),
            'active' => $document->relativePath === $current?->relativePath,
            'expanded' => $expanded,
            'children' => $children,
        ];
    }

    /**
     * @return list<BreadcrumbItem>
     */
    private function breadcrumbs(ManualManifest $manifest, DocumentDescriptor $document): array {
        $breadcrumbs = [];
        $rootIndex = $manifest->directoryIndexDocuments[''] ?? null;

        if ($rootIndex !== null) {
            if ($document->relativePath === $rootIndex->relativePath) {
                return [new BreadcrumbItem($rootIndex->title, $this->documentUrl($rootIndex->routePath))];
            }

            if (! $rootIndex->hidden) {
                $breadcrumbs[] = new BreadcrumbItem($rootIndex->title, $this->documentUrl($rootIndex->routePath));
            }
        }

        $ancestorSegments = $document->isIndex
            ? array_slice($document->directorySegments, 0, -1)
            : $document->directorySegments;

        foreach ($ancestorSegments as $index => $segment) {
            $directoryPath = implode('/', array_slice($document->directorySegments, 0, $index + 1));
            $indexDocument = $manifest->directoryIndexDocuments[$directoryPath] ?? null;

            if ($indexDocument !== null && ! $indexDocument->hidden) {
                $breadcrumbs[] = new BreadcrumbItem($indexDocument->title, $this->documentUrl($indexDocument->routePath));

                continue;
            }

            $breadcrumbs[] = new BreadcrumbItem(FileLabel::of($segment), null);
        }

        $breadcrumbs[] = new BreadcrumbItem($document->title, $this->documentUrl($document->routePath));

        return $breadcrumbs;
    }

    /**
     * @return array<string, string>|null
     */
    private function linkPayload(?DocumentDescriptor $document): ?array {
        if ($document === null) {
            return null;
        }

        return [
            'title' => $document->title,
            'url' => $this->documentUrl($document->routePath),
        ];
    }

    /**
     * Rendered with portable URLs and shared by every host.
     */
    private function portableHtml(DocumentDescriptor $document, ManualManifest $manifest): string {
        $key = $this->cache->key(
            'page',
            $manifest->signature,
            $document->relativePath,
            (string) (int) $this->config->get('manual.images.enabled', true),
            (string) $this->config->get('manual.images.path', '_images'),
            ...ManualText::inContent(),
        );

        return $this->cache->remember($key, function () use ($document, $manifest): string {
            $urls = $this->portableUrls->generator();

            return $this->renderer->render(
                $document,
                $manifest,
                fn(string $path): string => $urls->route('manual.document', ['path' => $path === '' ? null : $path]),
                $this->imageUrlGenerator($urls),
            );
        });
    }

    private function imageUrlGenerator(UrlGenerator $urls): ?Closure {
        if (! (bool) $this->config->get('manual.images.enabled', true) || ! Route::has('manual.image')) {
            return null;
        }

        // Encoded braces lead to a missing image instead of an error in the whole page.
        return fn(string $path): string => $urls->route('manual.image', [
            'path' => str_replace(['{', '}'], ['%7B', '%7D'], $path),
        ]);
    }

    private function documentUrl(string $routePath): string {
        return route('manual.document', [
            'path' => $routePath === '' ? null : $routePath,
        ]);
    }

    /**
     * @return list<array{title: string, description: string|null, url: string}>
     */
    private function sectionPages(ManualManifest $manifest, DocumentDescriptor $index): array {
        $section = $manifest->navigationRoot->descendant($index->directorySegments);

        return array_map(function (DocumentDescriptor|NavigationNode $entry): array {
            $isSection = $entry instanceof NavigationNode;
            // A section without an index page leads to its first page.
            $target = $isSection ? $entry->visibleDocuments()[0] : $entry;

            return [
                'title' => $isSection ? $entry->label() : $entry->title,
                'description' => $isSection ? $entry->visibleIndex()?->description : $entry->description,
                'url' => $this->documentUrl($target->routePath),
            ];
        }, $section?->entries() ?? []);
    }

    /**
     * @return list<DocumentError>
     */
    private function problems(ManualManifest $manifest): array {
        return (bool) $this->config->get('app.debug', false) ? $manifest->errors : [];
    }

    private function editUrl(DocumentDescriptor $document): ?string {
        $pattern = (string) $this->config->get('manual.edit_url', '');

        return $pattern === '' ? null : str_replace(
            '{path}',
            implode('/', array_map(rawurlencode(...), explode('/', $document->relativePath))),
            $pattern,
        );
    }

    private function searchEndpointUrl(): ?string {
        if (! (bool) $this->config->get('manual.search.enabled', true)) {
            return null;
        }

        if (trim((string) $this->config->get('manual.search.endpoint', '_manual/search.json'), '/') === '') {
            return null;
        }

        if (! Route::has('manual.search')) {
            return null;
        }

        return route('manual.search');
    }
}
