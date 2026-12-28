<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\Html;
use AffonsoPaulo\Manual\Support\ManualIcon;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Support\RawHtml;
use AffonsoPaulo\Manual\Support\Video;
use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Highlight\Highlighter;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use ReflectionClass;
use Throwable;

final class MarkdownRenderer {
    /**
     * GitHub style callouts: a quote starting with [!NOTE], [!TIP], [!IMPORTANT], [!WARNING] or [!CAUTION].
     */
    public const string CALLOUT_PATTERN = '/\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]/i';

    /**
     * Languages the highlighter does not know, mapped to the closest one. Null disables highlighting.
     */
    private const array LANGUAGES = [
        'blade' => 'xml',
        'dotenv' => 'ini',
        'env' => 'ini',
        'plain' => null,
        'text' => null,
        'txt' => null,
        'vue' => 'xml',
    ];

    /** Names shown above the code. The others appear as written. */
    private const array LANGUAGE_NAMES = [
        'bash' => 'Terminal',
        'blade' => 'Blade',
        'css' => 'CSS',
        'env' => '.env',
        'html' => 'HTML',
        'ini' => 'INI',
        'javascript' => 'JavaScript',
        'js' => 'JavaScript',
        'json' => 'JSON',
        'markdown' => 'Markdown',
        'md' => 'Markdown',
        'nginx' => 'Nginx',
        'php' => 'PHP',
        'python' => 'Python',
        'sh' => 'Terminal',
        'shell' => 'Terminal',
        'sql' => 'SQL',
        'ts' => 'TypeScript',
        'typescript' => 'TypeScript',
        'vue' => 'Vue',
        'xml' => 'XML',
        'yaml' => 'YAML',
        'yml' => 'YAML',
    ];

    private const int MAX_HIGHLIGHTED_BYTES = 200_000;

    /** Languages where many of these characters take a time that has nothing to do with the size of the code. */
    private const array SLOW_CHARACTERS = ['coffeescript' => '`', 'livescript' => '`', 'parser3' => '$', 'pgsql' => '$'];

    private readonly Highlighter $highlighter;

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly ManualPathResolver $paths,
        private readonly MediaLocator $media,
        private readonly FileLocator $files,
        private readonly PageReferences $references,
        private readonly BlockRenderer $blocks,
        private readonly ConfigRepository $config,
    ) {
        $this->highlighter = self::highlighter();
    }

    /**
     * An attribute selector without its end, as in "a[href {", kept css and scss running forever, also inside HTML and
     * JavaScript: what tells the mistake matches the end of a line without taking anything from it.
     */
    private static function highlighter(): Highlighter {
        $highlighter = new Highlighter();
        $folder = dirname((string) (new ReflectionClass(Highlighter::class))->getFileName()) . '/languages/';

        foreach (['css', 'scss'] as $name) {
            foreach (Highlighter::registerLanguage($name, $folder . $name . '.json', true)->contains ?? [] as $mode) {
                if (($mode->illegal ?? null) === '$') {
                    $mode->illegal = '\\n';
                }
            }
        }

        return $highlighter;
    }

    public function render(DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator, ?Closure $imageUrlGenerator = null, ?Closure $fileUrlGenerator = null): string {
        $html = $this->markdown->toHtml($document->markdown);

        return $this->postProcessHtml($html, $document, $manifest, $urlGenerator, $imageUrlGenerator, $fileUrlGenerator);
    }

    private function postProcessHtml(string $html, DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator, ?Closure $imageUrlGenerator, ?Closure $fileUrlGenerator): string {
        $dom = Html::document($html);

        /** @var DOMElement|null $container */
        $container = $dom->getElementsByTagName('div')->item(0);

        if ($container === null) {
            return $html;
        }

        $raw = new RawHtml();

        $this->highlightCodeBlocks($dom);
        $this->groupCodeTabs($dom);
        $this->wrapTables($dom);
        $this->markCallouts($dom);
        $this->wrapFigures($dom);
        $this->markZoom($dom);
        $this->addDarkVersions($dom, $document);
        $this->rewriteInternalLinks($dom, $document, $manifest, $urlGenerator);

        if ($imageUrlGenerator !== null) {
            $this->rewriteImageSources($dom, $document, $imageUrlGenerator);
        }

        if ($fileUrlGenerator !== null) {
            foreach ($this->references->files($dom, $document) as [$written, $suffix, $path, $replace]) {
                $replace($this->withSuffix($fileUrlGenerator($path), $suffix), (bool) ($this->files->details($path)['opens'] ?? false));
            }
        }

        $this->embedVideos($dom, $raw);
        $this->decorateLinks($dom, $raw);
        $this->markSteps($container);
        $this->blocks->renderAll($dom, $raw, $document, $manifest, $urlGenerator, $imageUrlGenerator);

        BlockRenderer::forgetPages($container);

        return $raw->restore($this->innerHtml($container));
    }

    private function highlightCodeBlocks(DOMDocument $dom): void {
        foreach (iterator_to_array($dom->getElementsByTagName('pre')) as $pre) {
            $code = $pre->firstChild;

            if (! $code instanceof DOMElement || $code->tagName !== 'code') {
                continue;
            }

            $written = preg_match('/(?:^|\s)language-(\S+)/', $code->getAttribute('class'), $matches) ? $matches[1] : null;
            $language = $this->highlight($dom, $code, $written);

            $code->setAttribute('class', trim('hljs ' . ($language === null ? '' : 'language-' . $language)));
            $pre->setAttribute('class', 'manual-code-block');
            $pre->setAttribute('tabindex', '0');

            // The wrapper keeps the label and the copy button still while the code scrolls.
            $wrapper = $dom->createElement('div');
            $wrapper->setAttribute('class', 'manual-code');
            $pre->parentNode?->replaceChild($wrapper, $pre);

            if ($written !== null) {
                $wrapper->setAttribute('data-language', $written);
            }

            foreach (['data-tab', 'data-overflow', 'data-mark'] as $option) {
                if ($code->hasAttribute($option)) {
                    $wrapper->setAttribute($option, $code->getAttribute($option));
                    $code->removeAttribute($option);
                }
            }

            $head = $dom->createElement('div');
            $head->setAttribute('class', 'manual-code-head');
            $name = $dom->createElement('span');
            $name->appendChild($dom->createTextNode($wrapper->getAttribute('data-tab') ?: $this->languageName($written ?? 'text')));
            $head->appendChild($name);
            $wrapper->appendChild($head);
            $wrapper->appendChild($pre);
        }
    }

    /**
     * Neighbors with a "tab" become a group. Without JavaScript they stay one below the other, with their names.
     */
    private function groupCodeTabs(DOMDocument $dom): void {
        foreach (iterator_to_array($dom->getElementsByTagName('div')) as $block) {
            if (! $this->isTab($block) || ($block->parentNode instanceof DOMElement && $block->parentNode->getAttribute('class') === 'manual-tabs')) {
                continue;
            }

            $tabs = [$block];

            while (($next = $this->nextElement($tabs[count($tabs) - 1])) !== null && $this->isTab($next)) {
                $tabs[] = $next;
            }

            if (count($tabs) > 1) {
                $group = $dom->createElement('div');
                $group->setAttribute('class', 'manual-tabs');
                $block->parentNode?->insertBefore($group, $block);
                array_walk($tabs, fn(DOMElement $tab): DOMNode => $group->appendChild($tab));
            }
        }
    }

    private function isTab(DOMElement $element): bool {
        return $element->getAttribute('class') === 'manual-code' && $element->hasAttribute('data-tab');
    }

    /**
     * The element right after this one, unless there is text between them.
     */
    private function nextElement(DOMElement $element): ?DOMElement {
        $next = $element->nextSibling;

        while ($next instanceof DOMText && trim($next->data) === '') {
            $next = $next->nextSibling;
        }

        return $next instanceof DOMElement ? $next : null;
    }

    private function languageName(string $written): string {
        return in_array(strtolower($written), ['plain', 'text', 'txt'], strict: true)
            ? ManualText::get('code_text')
            : self::LANGUAGE_NAMES[strtolower($written)] ?? $written;
    }

    /**
     * @return string|null  The language used, or null when the code was left as plain text.
     */
    private function highlight(DOMDocument $dom, DOMElement $code, ?string $written): ?string {
        $language = strtolower($written ?? 'text'); // Guessing the language gives random colors to the output of a command.

        if (array_key_exists($language, self::LANGUAGES)) {
            $language = self::LANGUAGES[$language];
        }

        // The time grows much faster than the code, and would exceed the limit of the request.
        if ($language === null || strlen($code->textContent) > self::MAX_HIGHLIGHTED_BYTES) {
            return null;
        }

        try {
            // The first one is the name that the others, such as "postgres", stand for.
            $slow = self::SLOW_CHARACTERS[$this->highlighter->getAliasesForLanguage($language)[0] ?? ''] ?? null;

            if ($slow !== null && substr_count($code->textContent, $slow) > 300) {
                return null;
            }

            $result = $this->highlighter->highlight($language, $code->textContent);
            $fragment = $dom->createDocumentFragment();

            // Control characters are not valid XML; such blocks stay without highlighting.
            if (! @$fragment->appendXML($result->value)) {
                return null;
            }
        } catch (Throwable) {
            return null; // Unknown language.
        }

        $code->textContent = '';
        $code->appendChild($fragment);

        return $result->language ?: null;
    }

    private function wrapTables(DOMDocument $dom): void {
        $tables = iterator_to_array($dom->getElementsByTagName('table'));

        foreach ($tables as $table) {
            $wrapper = $dom->createElement('div');
            $wrapper->setAttribute('class', 'manual-table-wrap');
            $wrapper->setAttribute('tabindex', '0');
            $table->parentNode?->insertBefore($wrapper, $table);
            $wrapper->appendChild($table);
        }
    }

    /**
     * The callouts of GitHub become the same block as [!NOTE] and [/NOTE].
     */
    private function markCallouts(DOMDocument $dom): void {
        foreach (iterator_to_array($dom->getElementsByTagName('blockquote')) as $quote) {
            $paragraph = $quote->getElementsByTagName('p')->item(0);
            $marker = $paragraph?->firstChild;

            if (! $paragraph instanceof DOMElement
                || $paragraph->parentNode !== $quote
                || ! $marker instanceof DOMText
                || ! preg_match('/^\s*' . substr(self::CALLOUT_PATTERN, 1, -2) . '[ \t]*(?:\n|$)/i', $marker->data, $matches)) {
                continue;
            }

            $type = strtolower($matches[1]);
            $marker->data = substr($marker->data, strlen($matches[0]));

            // Two spaces after the marker are a line break in Markdown.
            if ($marker->data === '' && $marker->nextSibling?->nodeName === 'br') {
                $paragraph->removeChild($marker->nextSibling);
            }

            if (trim($paragraph->textContent) === '' && $paragraph->getElementsByTagName('*')->length === 0) {
                $quote->removeChild($paragraph);
            }

            $block = $dom->createElement('div');
            $block->setAttribute('data-manual-block', $type);
            $block->setAttribute('data-options', '{}');
            $quote->parentNode?->replaceChild($block, $quote);

            while ($quote->firstChild !== null) {
                $block->appendChild($quote->firstChild);
            }
        }
    }

    /**
     * An image alone in its paragraph, with or without a link, becomes a figure captioned by the Markdown title.
     */
    private function wrapFigures(DOMDocument $dom): void {
        foreach (iterator_to_array($dom->getElementsByTagName('img')) as $image) {
            $parent = $image->parentNode;
            $content = $parent instanceof DOMElement && $parent->tagName === 'a' && $parent->childNodes->length === 1 ? $parent : $image;
            $paragraph = $content->parentNode;

            if (! $paragraph instanceof DOMElement || $paragraph->tagName !== 'p' || $paragraph->childNodes->length !== 1) {
                continue;
            }

            $figure = $dom->createElement('figure');
            $paragraph->parentNode?->replaceChild($figure, $paragraph);
            $figure->appendChild($content);

            if ($image->hasAttribute('title')) {
                $caption = $dom->createElement('figcaption');
                $caption->appendChild($dom->createTextNode($image->getAttribute('title')));
                $figure->appendChild($caption);
                $image->removeAttribute('title');
            }
        }
    }

    /**
     * "![What it shows](@media/tour.mp4)". Among other things there is no room for a player, so it becomes a link.
     */
    private function embedVideos(DOMDocument $dom, RawHtml $raw): void {
        foreach (iterator_to_array($dom->getElementsByTagName('img')) as $image) {
            $video = Video::from($image->getAttribute('src'));
            $parent = $image->parentNode;

            if ($video === null || ! $parent instanceof DOMElement) {
                continue;
            }

            $title = $image->getAttribute('alt');

            // A card has a link of its own, and shows images only.
            if ($this->isInCardWithLink($image)) {
                $parent->removeChild($image);
            } elseif ($parent->tagName === 'a') {
                $parent->replaceChild($dom->createTextNode($title ?: ManualText::get('video')), $image);
            } elseif ($parent->tagName === 'figure' || (in_array($parent->tagName, ['li', 'td', 'th'], strict: true) && $this->isAlone($image))) {
                $parent->replaceChild($raw->node($dom, $this->blocks->video($video, $title, $image->getAttribute('data-subtitles') ?: null)), $image);
            } else {
                $link = $dom->createElement('a');
                $link->setAttribute('href', $image->getAttribute('src'));
                $link->appendChild($dom->createTextNode($title ?: ManualText::get('video')));
                $parent->replaceChild($link, $image);
            }
        }
    }

    private function isInCardWithLink(DOMElement $image): bool {
        $item = $image->parentNode;

        while ($item instanceof DOMElement && $item->tagName !== 'li') {
            $item = $item->parentNode;
        }

        for ($block = $item; $block instanceof DOMElement; $block = $block->parentNode) {
            if ($block->getAttribute('data-manual-block') === 'cards') {
                return $item instanceof DOMElement && $item->getElementsByTagName('a')->length > 0;
            }
        }

        return false;
    }

    /**
     * In an item of a list, another list may come below.
     */
    private function isAlone(DOMElement $image): bool {
        foreach ($image->parentNode->childNodes ?? [] as $node) {
            if ($node !== $image && ! ($node instanceof DOMElement ? in_array($node->tagName, ['ul', 'ol'], strict: true) : trim($node->textContent) === '')) {
                return false;
            }
        }

        return true;
    }

    /**
     * An image with a link to itself opens larger. Without JavaScript it is an ordinary link.
     */
    private function markZoom(DOMDocument $dom): void {
        foreach ($dom->getElementsByTagName('a') as $link) {
            $image = $link->getElementsByTagName('img')->item(0);

            if ($image === null || trim($link->textContent) !== '' || Video::isFile($image->getAttribute('src'))) {
                continue;
            }

            $target = explode('#dark=', $link->getAttribute('href'))[0];

            if ($target !== '' && $target === explode('#dark=', $image->getAttribute('src'))[0]) {
                $link->setAttribute('href', $target);
                $link->setAttribute('data-manual-zoom', '');
            }
        }
    }

    /**
     * The version for the dark theme goes beside the light one, and the styles show only one of them.
     */
    private function addDarkVersions(DOMDocument $dom, DocumentDescriptor $document): void {
        foreach (iterator_to_array($dom->getElementsByTagName('img')) as $image) {
            [$light, $written] = array_pad(explode('#dark=', $image->getAttribute('src'), 2), 2, null);

            if (Video::isFile($light)) {
                continue;
            }

            $image->setAttribute('src', $light);
            $dark = $written === null ? $this->siblingDarkVersion($light, $document) : $this->references->darkReference($light, $written, $document);

            // Without the styles of the package both would be visible.
            if ($dark === null || ! (bool) $this->config->get('manual.assets.enabled', true)) {
                continue;
            }

            // Only the visible one is downloaded. The size keeps the text in place while it arrives.
            $image->setAttribute('loading', 'lazy');
            $copy = $image->cloneNode();

            if (! $copy instanceof DOMElement) {
                continue;
            }

            $copy->setAttribute('src', $dark);

            foreach ([['light', $image], ['dark', $copy]] as [$theme, $version]) {
                $version->setAttribute('class', trim($version->getAttribute('class') . ' manual-only-' . $theme));
                $path = $this->references->imagePath($version->getAttribute('src'), $document);
                $file = $path === null ? null : $this->media->find($path);
                $size = $file === null ? false : @getimagesize($file['path']);

                // A size chosen by the author is kept.
                if ($size !== false && $size[0] > 0 && ! $version->hasAttribute('width') && ! $version->hasAttribute('height')) {
                    $version->setAttribute('width', (string) $size[0]);
                    $version->setAttribute('height', (string) $size[1]);
                }
            }

            $image->parentNode?->insertBefore($copy, $image->nextSibling);
        }
    }

    private function siblingDarkVersion(string $light, DocumentDescriptor $document): ?string {
        $path = $this->references->imagePath($light, $document);
        $dark = $path === null ? null : $this->media->darkVersion($path);

        return $dark === null ? null : '@media/' . implode('/', array_map(rawurlencode(...), explode('/', substr($dark, strlen($this->paths->mediaFolder()) + 1))));
    }

    /**
     * Buttons and icons asked for by the markers in front of the links.
     */
    private function decorateLinks(DOMDocument $dom, RawHtml $raw): void {
        foreach (iterator_to_array($dom->getElementsByTagName('a')) as $link) {
            if ($this->isInCards($link)) {
                continue; // There the icon belongs to the card.
            }

            $icon = ManualIcon::svg($link->getAttribute('data-manual-icon'));
            $link->removeAttribute('data-manual-icon');

            if ($icon !== '') {
                $link->insertBefore($raw->node($dom, $icon), $link->firstChild);
            }

            if (! $link->hasAttribute('data-manual-button')) {
                continue;
            }

            $style = $link->getAttribute('data-manual-button');
            $link->removeAttribute('data-manual-button');
            $link->setAttribute('class', trim($link->getAttribute('class') . ' manual-button' . ($style === '' ? '' : ' manual-button-' . $style)));
            $paragraph = $link->parentNode;

            if ($paragraph instanceof DOMElement && $paragraph->tagName === 'p' && $this->hasOnlyLinks($paragraph)) {
                $paragraph->setAttribute('class', 'manual-actions');
            }
        }
    }

    /**
     * Two or more headings such as "## 1. Install" are steps: each one is grouped with the text that follows it.
     */
    private function markSteps(DOMElement $container): void {
        $steps = array_filter(
            iterator_to_array($container->childNodes, preserve_keys: false),
            fn(DOMNode $node): bool => $node->nodeName === 'h2' && preg_match('/^\d+\. \S/', $node->textContent) === 1,
        );

        if (count($steps) < 2) {
            return;
        }

        foreach ($steps as $heading) {
            $text = $heading->firstChild;

            if (! $text instanceof DOMText || ! preg_match('/^(\d+)\.\s+/', $text->data, $matches)) {
                continue; // The number is inside another element.
            }

            $text->data = substr($text->data, strlen($matches[0]));
            $number = $this->element($container, 'span', 'manual-step-number');
            $number->appendChild(new DOMText($matches[1]));
            $heading->insertBefore($number, $text);
            $step = $this->element($container, 'div', 'manual-step');
            $container->insertBefore($step, $heading);

            do {
                $next = $step->nextSibling;

                if ($next !== null) {
                    $step->appendChild($next);
                }
            } while ($step->nextSibling !== null && ! in_array($step->nextSibling->nodeName, ['h1', 'h2'], strict: true));
        }
    }

    private function element(DOMElement $parent, string $name, string $class): DOMElement {
        $element = $parent->appendChild(new DOMElement($name));
        $element->setAttribute('class', $class);

        return $element;
    }

    private function isInCards(DOMNode $node): bool {
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if ($parent->getAttribute('data-manual-block') === 'cards') {
                return true;
            }
        }

        return false;
    }

    private function hasOnlyLinks(DOMElement $paragraph): bool {
        foreach ($paragraph->childNodes as $child) {
            if (! ($child instanceof DOMElement && in_array($child->tagName, ['a', 'br'], strict: true)) && trim($child->textContent) !== '') {
                return false;
            }
        }

        return true;
    }

    private function rewriteInternalLinks(DOMDocument $dom, DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator): void {
        foreach ($this->references->pages($dom, $document) as [$node, $path, $suffix]) {
            $target = $this->references->resolveLinkedDocument($manifest, $document, $path);

            if ($target !== null) {
                $node->setAttribute('href', $urlGenerator($target->routePath) . $this->references->toExistingSection($target, $suffix));
                $node->setAttribute(BlockRenderer::PAGE_ATTRIBUTE, $target->relativePath);
                $this->nameAfterPage($dom, $node, isset($manifest->denied[$target->relativePath]) ? ManualText::get('restricted_page') : $target->title);
            } elseif (str_ends_with(strtolower($path), '.md') || str_starts_with($path, '@/')) {
                // To the screen of a missing page, which helps the author to create it.
                $missing = $this->references->resolveRelativePath($document, $path);
                // "guide/index" and not "guide", which would create another file. It leads to the section once it exists.
                $isIndex = preg_match('~(?:^|/)index\.md$~i', $missing) === 1;
                $node->setAttribute('href', $urlGenerator(ltrim(ManualPathResolver::routePathOf($missing) . ($isIndex ? '/index' : ''), '/')) . $suffix);
                $node->setAttribute('data-broken-link', '');
            } elseif ($this->references->isMissing($path, $document, $manifest)) {
                $node->setAttribute('data-broken-link', '');
            } elseif ($this->references->isElsewhere($path, $manifest)) {
                $node->setAttribute('href', ManualUrl::application($node->getAttribute('href')));
            }
        }

        foreach ($dom->getElementsByTagName('a') as $link) {
            if (str_starts_with($link->getAttribute('href'), '#')) {
                $link->setAttribute('href', $this->references->toExistingSection($document, $link->getAttribute('href')));
            }
        }
    }

    /**
     * "[](page.md)" has the title of the page, unless the reader cannot open it.
     */
    private function nameAfterPage(DOMDocument $dom, DOMElement $link, string $name): void {
        if ($link->childNodes->length === 0) {
            $link->appendChild($dom->createTextNode($name));
        }
    }

    private function rewriteImageSources(DOMDocument $dom, DocumentDescriptor $document, Closure $imageUrlGenerator): void {
        foreach ($this->references->images($dom, $document) as [$node, $attribute, , $suffix, $path]) {
            $node->setAttribute($attribute, $this->withSuffix($imageUrlGenerator($path), $suffix));
            $subtitles = $node->tagName === 'img' ? $this->media->subtitlesOf($path) : null;

            if ($subtitles !== null) {
                $node->setAttribute('data-subtitles', $imageUrlGenerator($subtitles));
            }
        }
    }

    /**
     * The address may already have a query of its own.
     */
    private function withSuffix(string $url, string $suffix): string {
        return $url . (str_contains($url, '?') && str_starts_with($suffix, '?') ? '&' . substr($suffix, 1) : $suffix);
    }

    private function innerHtml(DOMNode $node): string {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument?->saveHTML($child) ?? '';
        }

        return $html;
    }
}
