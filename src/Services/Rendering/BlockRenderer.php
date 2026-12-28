<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Markdown\ManualBlock;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Support\FileCard;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\RawHtml;
use AffonsoPaulo\Manual\Support\Video;
use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

/**
 * Turns the blocks of a page into the views of "manual::blocks". A new view there is a new block.
 *
 * @phpstan-import-type Card from PageCards
 */
final class BlockRenderer {
    /** Set by MarkdownRenderer on links to pages, and removed before they become text. */
    public const string PAGE_ATTRIBUTE = 'data-manual-page';

    public function __construct(
        private readonly ViewFactory $views,
        private readonly PageCards $cards,
        private readonly FileLocator $files,
    ) {
    }

    /**
     * The view of a block, or null when the block does not exist.
     */
    public function view(string $name): ?string {
        // The view that the callouts share, which is not a block.
        if ($name === 'callout') {
            return null;
        }

        $candidates = ['manual::blocks.' . $name];

        if (in_array($name, ManualBlock::CALLOUTS, strict: true)) {
            $candidates[] = 'manual::blocks.callout';
        }

        foreach ($candidates as $view) {
            if ($this->views->exists($view)) {
                return $view;
            }
        }

        return null;
    }

    /**
     * Whether the application has its own view for the block, which decides its own options.
     */
    public function isCustom(string $name): bool {
        $name = $this->view($name);
        $view = $name === null ? null : $this->views->make($name);
        $path = $view instanceof View ? $view->getPath() : null;

        return $path !== null && ! str_starts_with((string) realpath($path), dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'resources');
    }

    /**
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     */
    public function renderAll(DOMDocument $dom, RawHtml $raw, DocumentDescriptor $document, ManualManifest $manifest, Closure $url, ?Closure $imageUrl): void {
        // The last ones first: what is inside a block is ready before the block itself.
        foreach (array_reverse(iterator_to_array($dom->getElementsByTagName('div'), preserve_keys: false)) as $element) {
            $name = $element->getAttribute('data-manual-block');

            // Those inside a header are rendered together with it.
            if ($name === '' || ($name === 'aside' && $this->isBlock($element->parentNode, 'hero'))) {
                continue;
            }

            $element->parentNode?->replaceChild(
                $raw->node($dom, $this->render($element, $name, $document, $manifest, $url, $imageUrl)),
                $element,
            );
        }
    }

    /**
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     */
    private function render(DOMElement $element, string $name, DocumentDescriptor $document, ManualManifest $manifest, Closure $url, ?Closure $imageUrl): string {
        $options = (array) json_decode($element->getAttribute('data-options'), associative: true);
        $view = $this->view($name);

        if ($view === null) {
            return '<p>[!' . e(strtoupper($name)) . "]</p>\n" . $this->innerHtml($element);
        }

        $data = match (true) {
            $name === 'hero' => $this->hero($element, $document, $manifest, $url, $imageUrl),
            $name === 'cards' => ['cards' => $this->cards($element, $options, $document, $manifest, $url, $imageUrl)],
            in_array($name, ManualBlock::CALLOUTS, strict: true) => ['title' => $options['title'] ?? ManualText::get('callout_' . $name)],
            $name === 'file' => ['file' => FileCard::from($options['url'] ?? '', $this->files->details($element->getAttribute('data-file')))],
            default => [],
        };

        return $this->html($view, [
            'name' => $name,
            'options' => $options,
            'document' => $document,
            'content' => new HtmlString(trim($this->innerHtml($element))),
            ...$data,
        ]);
    }

    public function video(Video $video, string $title, ?string $subtitles = null): string {
        return $this->html('manual::partials.video', ['video' => $video, 'title' => $title ?: ManualText::get('video'), 'subtitles' => $subtitles]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function html(string $view, array $data): string {
        return $this->views->make($view, $data)->render();
    }

    /**
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     * @return array{aside: HtmlString|null, asideFirst: bool, content: HtmlString}
     */
    private function hero(DOMElement $element, DocumentDescriptor $document, ManualManifest $manifest, Closure $url, ?Closure $imageUrl): array {
        $aside = '';
        $first = null;

        foreach (iterator_to_array($element->childNodes, preserve_keys: false) as $child) {
            if ($this->isBlock($child, 'aside')) {
                $first ??= true;
                $aside .= $this->render($child, 'aside', $document, $manifest, $url, $imageUrl);
                $element->removeChild($child);
            } elseif ($child->nodeType === XML_ELEMENT_NODE || trim($child->textContent) !== '') {
                $first ??= false;
            }
        }

        return [
            'aside' => $aside === '' ? null : new HtmlString($aside),
            'asideFirst' => $aside !== '' && $first === true,
            'content' => new HtmlString(trim($this->innerHtml($element))),
        ];
    }

    /**
     * @param  array<string, string>  $options
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     * @return list<Card>
     */
    private function cards(DOMElement $element, array $options, DocumentDescriptor $document, ManualManifest $manifest, Closure $url, ?Closure $imageUrl): array {
        $names = fn(string $option): ?array => isset($options[$option])
            ? array_values(array_filter(array_map(trim(...), explode(',', $options[$option]))))
            : null;

        return match ($options['from'] ?? null) {
            'sections' => $this->cards->sections($manifest, $url, $names('only'), $names('except') ?? []),
            'pages' => $this->cards->siblings($manifest, $document, $url, $imageUrl),
            'recent' => $this->cards->recent($manifest, $url, max(1, (int) ($options['limit'] ?? 3))),
            default => $this->listedCards($element, $manifest, $url, $imageUrl),
        };
    }

    /**
     * "- [!ICON github] [Title](page.md) Description", or an image in place of the icon. What is not written comes
     * from the page.
     *
     * @param  Closure(string): string  $url
     * @param  (Closure(string): string)|null  $imageUrl
     * @return list<Card>
     */
    private function listedCards(DOMElement $element, ManualManifest $manifest, Closure $url, ?Closure $imageUrl): array {
        $cards = [];

        foreach ($element->getElementsByTagName('li') as $item) {
            // A list inside an item has cards of its own.
            foreach (iterator_to_array($item->childNodes) as $child) {
                if ($child instanceof DOMElement && in_array($child->tagName, ['ul', 'ol'], strict: true)) {
                    $item->parentNode?->insertBefore($child, $item->nextSibling);
                }
            }

            $images = iterator_to_array($item->getElementsByTagName('img'));
            // An image alone in its paragraph has a link of its own, which opens it.
            $links = array_filter(iterator_to_array($item->getElementsByTagName('a')), fn(DOMElement $link): bool => ! $link->hasAttribute('data-manual-zoom'));
            $link = array_shift($links);

            if ($link === null) {
                continue;
            }

            $path = $link->getAttribute(self::PAGE_ATTRIBUTE);
            $page = $path === '' ? null : $manifest->documentsByRelativePath[$path] ?? $manifest->others?->documentsByRelativePath[$path] ?? null;

            if ($page !== null && isset($manifest->denied[$page->relativePath])) {
                continue; // Its title and description are for those who can open it.
            }

            $card = $page === null
                ? ['title' => $link->getAttribute('href'), 'description' => null, 'icon' => null, 'image' => null, 'color' => null]
                : $this->cards->withSectionIcon($manifest, $page, $this->cards->page($manifest, $page, $url));
            $title = trim($link->textContent);
            $icon = $link->getAttribute('data-manual-icon');
            $address = $link->getAttribute('href');
            $newTab = $link->getAttribute('target') === '_blank';
            $link->parentNode?->removeChild($link);
            // What separates the two, as in "[Page](page.md): text", is not part of the text.
            $description = trim((string) preg_replace(['/\s+/u', '/^ ?[:–—-](?= |$)/u'], [' ', ''], $item->textContent));

            $cards[] = [
                ...$card,
                'title' => $title === '' ? $card['title'] : $title,
                'description' => $description === '' ? $card['description'] : $description,
                'url' => $address,
                'newTab' => $newTab,
                'icon' => $icon === '' ? $card['icon'] ?? 'link' : $icon,
                'image' => $imageUrl === null ? $card['image'] : $this->writtenImage($images) ?? $card['image'],
            ];
        }

        return $cards;
    }

    /**
     * The version for the dark theme is already beside the light one.
     *
     * @param  array<DOMElement>  $images
     * @return array{light: string, dark: string|null}|null
     */
    private function writtenImage(array $images): ?array {
        $dark = null;
        $light = null;

        foreach ($images as $image) {
            if (str_contains($image->getAttribute('class'), 'manual-only-dark')) {
                $dark ??= $image->getAttribute('src');
            } else {
                $light ??= $image->getAttribute('src');
            }
        }

        return $light === null ? null : ['light' => $light, 'dark' => $dark];
    }

    /**
     * @phpstan-assert-if-true DOMElement $node
     */
    private function isBlock(?DOMNode $node, string $name): bool {
        return $node instanceof DOMElement && $node->getAttribute('data-manual-block') === $name;
    }

    /**
     * In the DOM, and never in the finished HTML: there, what an author wrote could look like the attribute.
     */
    public static function forgetPages(DOMElement $element): void {
        foreach ($element->getElementsByTagName('a') as $link) {
            $link->removeAttribute(self::PAGE_ATTRIBUTE);
        }
    }

    private function innerHtml(DOMElement $element): string {
        self::forgetPages($element);
        $html = '';

        foreach ($element->childNodes as $child) {
            $html .= $element->ownerDocument?->saveHTML($child) ?: '';
        }

        return $html;
    }
}
