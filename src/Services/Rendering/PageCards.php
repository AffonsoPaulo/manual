<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Data\NavigationNode;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\NumberedName;
use Closure;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Pages and sections as cards: a title, a description, an address and what identifies them at a glance.
 *
 * @phpstan-type Card array{title: string, description: string|null, url: string, icon: string|null, image: array{light: string, dark: string|null}|null, color: array{string, string}|null, newTab?: bool}
 */
final class PageCards {
    public function __construct(
        private readonly ConfigRepository $config,
        private readonly MediaLocator $media,
        private readonly ManualPathResolver $paths,
    ) {
    }

    /**
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     * @return Card
     */
    public function page(ManualManifest $manifest, DocumentDescriptor $document, Closure $url, ?Closure $imageUrl = null): array {
        return [
            'title' => $document->title,
            'description' => $document->description,
            'url' => $url($document->routePath),
            'icon' => $document->frontMatter['icon'] ?? null,
            'image' => $this->image($document, $imageUrl),
            'color' => $this->color($manifest, $document->directorySegments),
        ];
    }

    /**
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     * @return Card
     */
    public function section(ManualManifest $manifest, NavigationNode $section, Closure $url, ?Closure $imageUrl = null): array {
        $index = $section->visibleIndex();

        return [
            'title' => $section->label(),
            'description' => $index?->description,
            // A section without an index page leads to its first page.
            'url' => $url($section->visibleDocuments()[0]->routePath),
            'icon' => $section->icon(),
            'image' => $index === null ? null : $this->image($index, $imageUrl),
            'color' => $this->color($manifest, explode('/', $section->path)),
        ];
    }

    /**
     * What is in the same folder, in the order of the menu.
     *
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     * @return list<Card>
     */
    public function siblings(ManualManifest $manifest, DocumentDescriptor $document, Closure $url, ?Closure $imageUrl = null): array {
        $section = $manifest->navigationRoot->descendant($document->directorySegments);
        $entries = array_filter(
            $section?->entries() ?? [],
            fn(DocumentDescriptor|NavigationNode $entry): bool => $entry instanceof NavigationNode || $entry->relativePath !== $document->relativePath,
        );

        return array_values(array_map(
            fn(DocumentDescriptor|NavigationNode $entry): array => $entry instanceof NavigationNode
                ? $this->section($manifest, $entry, $url, $imageUrl)
                : $this->page($manifest, $entry, $url, $imageUrl),
            $entries,
        ));
    }

    /**
     * @param  Closure(string): string  $url
     * @param  list<string>|null  $only  Addresses or folders, in the order wanted.
     * @param  list<string>  $except
     * @return list<Card>
     */
    public function sections(ManualManifest $manifest, Closure $url, ?array $only = null, array $except = []): array {
        $sections = array_filter($manifest->navigationRoot->entries(), fn(mixed $entry): bool => $entry instanceof NavigationNode);
        $named = fn(NavigationNode $section, string $name): bool => in_array($name, $this->namesOf($section), strict: true);
        $sections = array_filter($sections, fn(NavigationNode $section): bool => array_filter($except, fn(string $name): bool => $named($section, $name)) === []);

        if ($only !== null) {
            $sections = array_merge(...array_map(
                fn(string $name): array => array_filter($sections, fn(NavigationNode $section): bool => $named($section, $name)),
                $only,
            ));
        }

        return array_values(array_map(fn(NavigationNode $section): array => $this->section($manifest, $section, $url), $sections));
    }

    /**
     * What "only" and "except" accept for each section of the first level.
     *
     * @return list<list<string>>
     */
    public function sectionNames(ManualManifest $manifest): array {
        return array_values(array_map($this->namesOf(...), array_filter($manifest->navigationRoot->entries(), fn(mixed $entry): bool => $entry instanceof NavigationNode)));
    }

    /**
     * @return list<string>  The address first, which is what an author sees.
     */
    private function namesOf(NavigationNode $section): array {
        return array_values(array_unique(array_filter([$section->visibleIndex()?->routePath, NumberedName::without($section->name), $section->name], filled(...))));
    }

    /**
     * @param  Closure(string): string  $url
     * @return list<Card>
     */
    public function recent(ManualManifest $manifest, Closure $url, int $limit): array {
        $date = fn(DocumentDescriptor $document): string => $document->frontMatter['updated'] ?? $document->frontMatter['published'] ?? '';
        $documents = array_filter($manifest->visibleDocuments, fn(DocumentDescriptor $document): bool => $date($document) !== '');
        usort($documents, fn(DocumentDescriptor $left, DocumentDescriptor $right): int => strcmp($date($right), $date($left)));

        return array_map(
            fn(DocumentDescriptor $document): array => $this->withSectionIcon($manifest, $document, $this->page($manifest, $document, $url)),
            array_slice($documents, 0, $limit),
        );
    }

    /**
     * Outside its section, a page is recognized by the icon of the section.
     *
     * @param  Card  $card
     * @return Card
     */
    public function withSectionIcon(ManualManifest $manifest, DocumentDescriptor $document, array $card): array {
        $card['icon'] ??= $manifest->navigationRoot->descendant(array_slice($document->directorySegments, 0, 1))?->icon();
        $card['image'] = null;

        return $card;
    }

    /**
     * @param  list<string>  $segments
     * @return array{string, string}|null
     */
    public function color(ManualManifest $manifest, array $segments): ?array {
        return (bool) $this->config->get('manual.section_colors', true) ? $manifest->navigationRoot->colorOf($segments) : null;
    }

    /**
     * The "image" of a page, from the images folder.
     */
    public function imagePath(DocumentDescriptor $document): ?string {
        $image = trim((string) ($document->frontMatter['image'] ?? ''));

        return $image === '' ? null : $this->paths->mediaFolder() . '/' . preg_replace('~^(?:@media)?/+~', '', $image);
    }

    /**
     * @param  (Closure(string): string)|null  $imageUrl
     * @return array{light: string, dark: string|null}|null
     */
    private function image(DocumentDescriptor $document, ?Closure $imageUrl): ?array {
        $path = $this->imagePath($document);

        if ($path === null || $imageUrl === null || $this->media->find($path) === null) {
            return null;
        }

        $dark = $this->media->darkVersion($path);

        return ['light' => $imageUrl($path), 'dark' => $dark === null ? null : $imageUrl($dark)];
    }
}
