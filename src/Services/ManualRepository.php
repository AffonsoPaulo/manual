<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services;

use AffonsoPaulo\Manual\Data\BreadcrumbItem;
use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\DocumentError;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Data\NavigationNode;
use AffonsoPaulo\Manual\Data\RenderedManualPage;
use AffonsoPaulo\Manual\Exceptions\DocumentNotFoundException;
use AffonsoPaulo\Manual\Exceptions\ManualException;
use AffonsoPaulo\Manual\Services\Checks\PageChecker;
use AffonsoPaulo\Manual\Services\Checks\ReferenceChecker;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\Files\SharedFolders;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownRenderer;
use AffonsoPaulo\Manual\Services\Rendering\PageCards;
use AffonsoPaulo\Manual\Support\FileLabel;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Support\SectionColor;
use Closure;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use Normalizer;
use Throwable;

final class ManualRepository {
    public function __construct(
        private readonly DocumentScanner $scanner,
        private readonly MarkdownRenderer $renderer,
        private readonly ManualCache $cache,
        private readonly SearchIndexer $searchIndexer,
        private readonly PortableUrls $portableUrls,
        private readonly PageChecker $checker,
        private readonly ReferenceChecker $references,
        private readonly PageCards $cards,
        private readonly MediaLocator $media,
        private readonly FileLocator $files,
        private readonly SharedFolders $folders,
        private readonly PageAccess $access,
        private readonly ConfigRepository $config,
    ) {
    }

    public function page(string $routePath): RenderedManualPage {
        $portable = $this->portableForReader();
        $manifest = $this->scanner->localize($portable);
        $normalizedRoute = trim($routePath, '/');
        $normalizedRoute = Normalizer::normalize($normalizedRoute) ?: $normalizedRoute;
        $document = $manifest->documentForRoute($normalizedRoute);
        $portableDocument = $portable->documentForRoute($normalizedRoute);

        if ($document === null || $portableDocument === null) {
            throw $manifest->errorForRoute($normalizedRoute)?->toException() ?? new DocumentNotFoundException(sprintf(
                'Manual document not found for route "%s".',
                $normalizedRoute === '' ? '/' : $normalizedRoute,
            ));
        }

        $debug = (bool) $this->config->get('app.debug', false);
        $html = $this->portableUrls->expand($this->portableHtml($portableDocument, $portable));
        $navigation = $this->navigation($manifest, $document);
        $children = $document->isIndex ? $this->cards->siblings($manifest, $document, ManualUrl::document(...), ManualUrl::media(...)) : [];
        $warnings = $debug ? $this->checker->warnings($portableDocument, $portable) : [];

        return new RenderedManualPage(
            document: $document,
            html: $html,
            navigation: $navigation,
            breadcrumbs: $this->breadcrumbs($manifest, $document),
            previous: $this->linkPayload($manifest->previousVisibleDocument($document)),
            next: $this->linkPayload($manifest->nextVisibleDocument($document)),
            siteTitle: (string) $this->config->get('manual.site_title', 'Documentation'),
            searchEndpoint: $this->searchEndpointUrl(),
            children: $children,
            editUrl: $this->editUrl($document),
            problems: $this->problems($manifest),
            warnings: $warnings,
            version: $this->version([$html, $navigation, $children, $manifest->errors, $warnings, $document->frontMatter]),
            actions: $this->pageActions($document),
            sectionColor: SectionColor::cssClass($this->cards->color($manifest, $document->directorySegments)),
            sectionColors: $this->sectionColors($manifest),
            middleware: $manifest->middlewareOf($document->relativePath),
        );
    }

    /**
     * The manual as the reader of this request sees it: without what the middleware does not let them open.
     */
    private function portableForReader(): ManualManifest {
        $manifest = $this->scanner->scanPortable();

        return $manifest->without($this->access->denied($manifest));
    }

    /**
     * Whether the page exists in the current language, even if it is invalid.
     */
    public function has(string $routePath): bool {
        $manifest = $this->scanner->scanPortable();

        return $manifest->documentForRoute($routePath) !== null || $manifest->errorForRoute($routePath) !== null;
    }

    /**
     * What the screens without a document need.
     *
     * @return array{siteTitle: string, navigation: list<array<string, mixed>>, searchEndpoint: string|null, problems: list<DocumentError>, warnings: list<string>, version: string, sectionColors: string}
     */
    public function layout(): array {
        $manifest = $this->scanner->localize($this->portableForReader());

        return [
            'siteTitle' => (string) $this->config->get('manual.site_title', 'Documentation'),
            'navigation' => $this->navigation($manifest, null),
            'searchEndpoint' => $manifest->visibleDocuments === [] ? null : $this->searchEndpointUrl(),
            'problems' => $this->problems($manifest),
            'warnings' => [],
            'version' => $this->version([$manifest->visibleDocuments, $manifest->errors]),
            'sectionColors' => $this->sectionColors($manifest),
        ];
    }

    /**
     * Where to send visitors of a manual without a root index.md. When there is nothing they can open, it is the first
     * page of all, whose middleware tells them what to do.
     *
     * @return array{url: string, middleware: list<string>|false}|null
     */
    public function firstPage(): ?array {
        $manifest = $this->portableForReader();
        $document = $manifest->visibleDocuments[0] ?? $manifest->without([])->visibleDocuments[0] ?? null;

        return $document === null ? null : [
            'url' => ManualUrl::document($document->routePath),
            'middleware' => isset($manifest->denied[$document->relativePath]) ? $manifest->middlewareOf($document->relativePath) : [],
        ];
    }

    /**
     * Where a page that changed its address is now, or the section of an address that ends in "index".
     *
     * @return array{url: string, middleware: list<string>|false}|null
     */
    public function movedPage(string $routePath): ?array {
        $manifest = $this->scanner->scanPortable();
        $routePath = Normalizer::normalize($routePath) ?: $routePath;
        $document = $manifest->documentMovedFrom($routePath)
            // The name of the file in the place of the address of its folder.
            ?? (preg_match('~^(?:(.+)/)?index$~D', $routePath, $matches) ? $manifest->documentForRoute($matches[1] ?? '') : null);

        return $document === null ? null : ['url' => ManualUrl::document($document->routePath), 'middleware' => $manifest->middlewareOf($document->relativePath)];
    }

    /**
     * Built on demand: everything it needs is already in the cached manifest.
     *
     * @return array{generated_at: string, documents: list<array<string, mixed>>}
     */
    public function searchIndex(): array {
        return $this->searchIndexer->build($this->scanner->localize($this->portableForReader()), ManualUrl::document(...));
    }

    /**
     * Validates every document of the current language and warms the cache.
     *
     * @return array{documents: int, visible_documents: int, cached_pages: int, search_documents: int, drafts: list<string>, warnings: array<string, list<string>>, restricted: array<string, int>, orphan_media: list<string>, errors: list<DocumentError>, routes: array<string, string>, used: array<string, array{media: list<string>, files: list<string>, middleware: list<string>|false}>}
     */
    public function build(): array {
        return $this->cache->together(fn(): array => $this->folders->readOnce($this->validate(...)));
    }

    /**
     * @return array{documents: int, visible_documents: int, cached_pages: int, search_documents: int, drafts: list<string>, warnings: array<string, list<string>>, restricted: array<string, int>, orphan_media: list<string>, errors: list<DocumentError>, routes: array<string, string>, used: array<string, array{media: list<string>, files: list<string>, middleware: list<string>|false}>}
     */
    private function validate(): array {
        $this->scanner->waitForSavedFiles();
        $manifest = $this->scanner->scanPortable();
        $limited = array_filter([...$manifest->documents, ...$manifest->others->documents ?? []], fn(DocumentDescriptor $document): bool => $manifest->middlewareOf($document->relativePath) !== []);
        // What a visitor who did not sign in sees: menus, links and cards without these pages.
        $public = $manifest->without(array_fill_keys(array_column($limited, 'relativePath'), true));
        $warnings = [];
        $restricted = [];
        $used = [];
        $errors = $manifest->errors;
        $mediaEnabled = (bool) $this->config->get('manual.media.enabled', true);

        foreach ($manifest->documents as $document) {
            try {
                $this->portableHtml($document, $manifest);

                if ($public !== $manifest && ! isset($public->denied[$document->relativePath])) {
                    $this->portableHtml($document, $public);
                }

                $warnings[$document->relativePath] = [...$this->checker->warnings($document, $manifest), ...$this->checker->unfinished($document)];
                $used[$document->relativePath] = [...$this->references->usedFiles($document), 'middleware' => $manifest->middlewareOf($document->relativePath)];
            } catch (Throwable $exception) {
                // Such as the view of a block of the application. The other pages still have to be checked.
                report($exception);
                $errors[] = new DocumentError($document->relativePath, $document->routePath, ManualException::class, sprintf('"%s" cannot be shown: %s', $document->relativePath, $exception->getMessage()));
            }

            if (($middleware = $manifest->middlewareOf($document->relativePath)) !== []) {
                $names = $middleware === false ? '' : implode(', ', $middleware);
                $restricted[$names] = ($restricted[$names] ?? 0) + 1;
            }
        }

        $searchEnabled = (bool) $this->config->get('manual.search.enabled', true);

        return [
            'documents' => count($manifest->documents),
            'visible_documents' => count($manifest->visibleDocuments),
            'cached_pages' => $this->cache->enabled() ? count($manifest->documents) : 0,
            'search_documents' => $searchEnabled ? count($manifest->visibleDocuments) : 0,
            'drafts' => array_column(array_filter($manifest->documents, fn(DocumentDescriptor $document): bool => $document->draft), 'relativePath'),
            'warnings' => array_filter($warnings),
            'restricted' => $restricted,
            'orphan_media' => $mediaEnabled ? $this->media->orphanDarkVersions() : [],
            'errors' => $errors,
            'routes' => array_map(fn(DocumentDescriptor $document): string => $document->relativePath, $manifest->documentsByRoute),
            'used' => $used,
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
            ...($home === null ? [] : [[...$item = $this->documentNavigationItem($home, $current), 'label' => ManualText::get('home_title'), 'icon' => $item['icon'] ?? 'house']]),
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

            $identity = ['icon' => $entry->icon(), 'color' => (bool) $this->config->get('manual.section_colors', true) ? SectionColor::cssClass($entry->color()) : ''];

            return $index !== null
                ? [...$this->documentNavigationItem($index, $current, $children, $expanded), ...$identity]
                : [
                    'label' => $entry->label(),
                    'url' => null,
                    'active' => false,
                    'expanded' => $expanded,
                    'children' => $children,
                    ...$identity,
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
            'url' => ManualUrl::document($document->routePath),
            'active' => $document->relativePath === $current?->relativePath,
            'expanded' => $expanded,
            'children' => $children,
            'icon' => $document->directorySegments === [] ? $document->frontMatter['icon'] ?? null : null,
            'color' => '',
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
                return [new BreadcrumbItem($rootIndex->title, ManualUrl::document($rootIndex->routePath))];
            }

            if (! $rootIndex->hidden) {
                $breadcrumbs[] = new BreadcrumbItem($rootIndex->title, ManualUrl::document($rootIndex->routePath));
            }
        }

        $ancestorSegments = $document->isIndex
            ? array_slice($document->directorySegments, 0, -1)
            : $document->directorySegments;

        foreach ($ancestorSegments as $index => $segment) {
            $directoryPath = implode('/', array_slice($document->directorySegments, 0, $index + 1));
            $indexDocument = $manifest->directoryIndexDocuments[$directoryPath] ?? null;

            if ($indexDocument !== null && ! $indexDocument->hidden) {
                $breadcrumbs[] = new BreadcrumbItem($indexDocument->title, ManualUrl::document($indexDocument->routePath));

                continue;
            }

            $breadcrumbs[] = new BreadcrumbItem(FileLabel::of($segment), null);
        }

        $breadcrumbs[] = new BreadcrumbItem($document->title, ManualUrl::document($document->routePath));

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
            'url' => ManualUrl::document($document->routePath),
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
            (string) (int) $this->config->get('manual.media.enabled', true),
            (string) $this->config->get('manual.media.path', '_media'),
            $this->media->signature(),
            $this->files->signature(),
            (string) json_encode($this->config->get('manual.files'), JSON_PARTIAL_OUTPUT_ON_ERROR),
            (string) json_encode($this->config->get(['manual.section_colors', 'manual.theme.colors', 'manual.assets.enabled']), JSON_PARTIAL_OUTPUT_ON_ERROR),
            // Cards and links do not tell what the reader cannot open.
            implode("\n", array_keys($manifest->denied)),
            ...ManualText::inContent(),
        );

        return $this->cache->remember($key, function () use ($document, $manifest): string {
            $urls = $this->portableUrls->generator();

            return $this->renderer->render(
                $document,
                $manifest,
                fn(string $path): string => ManualUrl::document($path, $urls),
                $this->fileUrlGenerator('media', 'manual.media', ManualUrl::media(...), $urls),
                $this->fileUrlGenerator('files', 'manual.file', ManualUrl::download(...), $urls),
            );
        });
    }

    /**
     * @param  Closure(string, UrlGenerator): string  $url
     * @return (Closure(string): string)|null
     */
    private function fileUrlGenerator(string $settings, string $route, Closure $url, UrlGenerator $urls): ?Closure {
        return (bool) $this->config->get('manual.' . $settings . '.enabled', true) && Route::has($route)
            ? fn(string $path): string => $url($path, $urls)
            : null;
    }

    /**
     * @return list<DocumentError>
     */
    private function problems(ManualManifest $manifest): array {
        return (bool) $this->config->get('app.debug', false) ? $manifest->errors : [];
    }

    /**
     * Tells a page that is open in the browser that it changed. Only while app.debug is on.
     *
     * @param  list<mixed>  $contents
     */
    private function version(array $contents): string {
        return (bool) $this->config->get('app.debug', false) ? hash('xxh128', (string) json_encode($contents, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) : '';
    }

    /**
     * The buttons of a page, in the order written. Editing needs an address.
     *
     * @return list<string>
     */
    private function pageActions(DocumentDescriptor $document): array {
        $actions = (array) ($document->frontMatter['page_actions'] ?? $this->config->get('manual.page_actions', FrontMatterParser::PAGE_ACTIONS));
        $available = $this->editUrl($document) === null ? array_diff(FrontMatterParser::PAGE_ACTIONS, ['edit']) : FrontMatterParser::PAGE_ACTIONS;

        return array_values(array_unique(array_filter($actions, fn(mixed $action): bool => in_array($action, $available, strict: true))));
    }

    /**
     * The rules behind the classes of the sections, for the head of the page.
     */
    private function sectionColors(ManualManifest $manifest): string {
        return (bool) $this->config->get('manual.section_colors', true) ? SectionColor::css($manifest->navigationRoot->colors($manifest->denied)) : '';
    }

    private function editUrl(DocumentDescriptor $document): ?string {
        $pattern = (string) $this->config->get('manual.edit_url', '');

        $path = ltrim(ManualLanguages::current() . '/' . $document->relativePath, '/');

        return $pattern === '' ? null : str_replace(
            '{path}',
            implode('/', array_map(rawurlencode(...), explode('/', $path))),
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

        return ManualUrl::withLanguage(route('manual.search'));
    }
}
