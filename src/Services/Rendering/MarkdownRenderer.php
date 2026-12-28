<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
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
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Throwable;
use WeakMap;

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

    /** @var WeakMap<DocumentDescriptor, string> Read once, however many links lead to the page. */
    private WeakMap $pageWithAnchors;

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly ManualPathResolver $paths,
        private readonly MediaLocator $media,
        private readonly FileLocator $files,
        private readonly PageCards $cards,
        private readonly BlockRenderer $blocks,
        private readonly Router $router,
        private readonly ConfigRepository $config,
    ) {
        $this->highlighter = self::highlighter();
        $this->pageWithAnchors = new WeakMap();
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
        $dom = $this->dom($html);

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
            foreach ($this->fileReferences($dom, $document) as [$written, $suffix, $path, $replace]) {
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
            $dark = $written === null ? $this->siblingDarkVersion($light, $document) : $this->darkReference($light, $written, $document);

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
                $path = $this->imagePath($version->getAttribute('src'), $document);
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
        $path = $this->imagePath($light, $document);
        $dark = $path === null ? null : $this->media->darkVersion($path);

        return $dark === null ? null : '@media/' . implode('/', array_map(rawurlencode(...), explode('/', substr($dark, strlen($this->paths->mediaFolder()) + 1))));
    }

    /**
     * What is written in "#dark=": a full address, @media/ or a path from the folder of the light image.
     */
    private function darkReference(string $light, string $written, DocumentDescriptor $document): ?string {
        if (preg_match('~^https?://~i', $written)) {
            return $written;
        }

        // Any other scheme could run a script or leave the site without the author noticing.
        if ($written === '' || preg_match('~^(?:[a-z][a-z0-9+\-.]*:|//)~i', $written)) {
            return null;
        }

        $reference = preg_match('~^@media/~', $written) ? $written : preg_replace('~[^/]*$~', '', explode('?', $light)[0]) . $written;
        $path = $this->imagePath($reference, $document);

        return $path === null || ($this->media->find($path) !== null && $this->media->hasExactName($path)) ? $reference : null;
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
        foreach ($this->pageReferences($dom, $document) as [$node, $path, $suffix]) {
            $target = $this->resolveLinkedDocument($manifest, $document, $path);

            if ($target !== null) {
                $node->setAttribute('href', $urlGenerator($target->routePath) . $this->toExistingSection($target, $suffix));
                $node->setAttribute(BlockRenderer::PAGE_ATTRIBUTE, $target->relativePath);
                $this->nameAfterPage($dom, $node, isset($manifest->denied[$target->relativePath]) ? ManualText::get('restricted_page') : $target->title);
            } elseif (str_ends_with(strtolower($path), '.md') || str_starts_with($path, '@/')) {
                // To the screen of a missing page, which helps the author to create it.
                $missing = $this->resolveRelativePath($document, $path);
                // "guide/index" and not "guide", which would create another file. It leads to the section once it exists.
                $isIndex = preg_match('~(?:^|/)index\.md$~i', $missing) === 1;
                $node->setAttribute('href', $urlGenerator(ltrim(ManualPathResolver::routePathOf($missing) . ($isIndex ? '/index' : ''), '/')) . $suffix);
                $node->setAttribute('data-broken-link', '');
            } elseif ($this->isMissing($path, $document, $manifest)) {
                $node->setAttribute('data-broken-link', '');
            } elseif ($this->isElsewhere($path, $manifest)) {
                $node->setAttribute('href', ManualUrl::application($node->getAttribute('href')));
            }
        }

        foreach ($dom->getElementsByTagName('a') as $link) {
            if (str_starts_with($link->getAttribute('href'), '#')) {
                $link->setAttribute('href', $this->toExistingSection($document, $link->getAttribute('href')));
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

    /**
     * GitHub and editors keep the accents in the address of a section, as in "#instalação". The same link works here.
     *
     * @param  string  $suffix  Query and fragment of a link.
     */
    private function toExistingSection(DocumentDescriptor $document, string $suffix): string {
        [$query, $fragment] = array_pad(explode('#', $suffix, 2), 2, '');
        $written = rawurldecode($fragment);
        $anchor = Str::slug($written);
        $anchors = array_column($document->headings, 'anchor');

        return ! in_array($written, $anchors, strict: true) && in_array($anchor, $anchors, strict: true)
            ? $query . '#' . $anchor
            : $suffix;
    }

    private function rewriteImageSources(DOMDocument $dom, DocumentDescriptor $document, Closure $imageUrlGenerator): void {
        foreach ($this->imageReferences($dom, $document) as [$node, $attribute, , $suffix, $path]) {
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

    /**
     * Links to files or sections that do not exist, and to drafts, as written by the author. The target is the
     * page that does not have the section.
     *
     * @return list<array{written: string, target: DocumentDescriptor|null}>
     */
    public function brokenLinks(DocumentDescriptor $document, ManualManifest $manifest): array {
        $broken = [];

        $dom = $this->dom($this->markdown->toHtml($document->markdown));

        foreach ($this->pageReferences($dom, $document) as [, $path, $suffix]) {
            $target = $this->resolveLinkedDocument($manifest, $document, $path);

            if ($target === null && $this->isMissing($path, $document, $manifest)) {
                $broken[$path] = ['written' => $path, 'target' => null];
            } elseif ($target !== null && (($target->draft && ! $document->draft) || ! $this->hasSection($target, $this->toExistingSection($target, $suffix)))) {
                $written = $path . rawurldecode($suffix);
                $broken[$written] = ['written' => $written, 'target' => $target];
            }
        }

        foreach ($dom->getElementsByTagName('a') as $link) {
            $reference = $link->getAttribute('href');

            if (str_starts_with($reference, '#') && ! $this->hasSection($document, $this->toExistingSection($document, $reference))) {
                $written = rawurldecode($reference);
                $broken[$written] = ['written' => $written, 'target' => $document];
            }
        }

        return array_values($broken);
    }

    /**
     * Whether a link that leads to no file of a page is a mistake, and not an address of the application.
     */
    private function isMissing(string $path, DocumentDescriptor $document, ManualManifest $manifest): bool {
        // A file beside the page, such as "template.xlsx", is never served. Addresses of the application start with "/".
        if (str_ends_with(strtolower($path), '.md') || str_starts_with($path, '@/') || (! str_starts_with($path, '/') && preg_match('/\.[a-z][a-z0-9]{1,4}$/i', $path) === 1)) {
            return true;
        }

        $prefix = rtrim('/' . ManualUrl::prefix(), '/');
        $address = $this->addressFrom($prefix . '/' . ($document->routePath === '' ? 'index' : $document->routePath), $path);

        // Without a prefix, any address may be of the application. In a domain of its own, only the ones that start with "/".
        if ($prefix === '' ? ManualUrl::domain() === null || str_starts_with($path, '/') : ! str_starts_with($address, $prefix . '/')) {
            return $prefix !== '' && $address !== $prefix && $this->forgotTheRoot($path, $manifest);
        }

        return ! $this->isOfTheManual(substr($address, strlen($prefix)), $manifest) && ! $this->isOfTheApplication($address, ManualUrl::domain());
    }

    /**
     * "/guide/install" is an address of the application, which has nothing there, and "@/guide/install" is a page.
     */
    private function forgotTheRoot(string $path, ManualManifest $manifest): bool {
        $route = ManualPathResolver::normalizeRoutePath($path);

        return str_starts_with($path, '/') && $route !== '' && $manifest->documentForPublicPath($route) !== null
            && ! file_exists(public_path($route)) && ! $this->isOfTheApplication('/' . $route, null);
    }

    /**
     * Whether an address, without the prefix, is of a page or of one of the folders of the manual, such as "_files".
     */
    private function isOfTheManual(string $address, ManualManifest $manifest): bool {
        // The address of an "index.md" leads to its section.
        $route = (string) preg_replace('~(?:^|/)index$~', '', ManualPathResolver::normalizeRoutePath($address));

        return $route === '' || str_starts_with($route, '_')
            || $manifest->documentForPublicPath($route) !== null
            || $manifest->documentMovedFrom($route) !== null;
    }

    /**
     * Whether an address such as "/orders" is of the application, and the manual is in a domain of its own.
     */
    private function isElsewhere(string $path, ManualManifest $manifest): bool {
        if (ManualUrl::domain() === null || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return false;
        }

        $prefix = ManualUrl::prefix();

        return $prefix === '' ? ! $this->isOfTheManual($path, $manifest) : ! str_starts_with($path . '/', '/' . $prefix . '/');
    }

    /**
     * The application may have a route of its own below the prefix of the manual, but not in the domain of the manual.
     */
    private function isOfTheApplication(string $address, ?string $domain): bool {
        try {
            $request = Request::create('http://' . ($domain ?? 'localhost') . $address);
        } catch (BadRequestException) {
            return false; // With a "\" or a space at the end.
        }

        // Not match(), which would write the parameters of this address in the route of the current request.
        [$last, $first] = Collection::make($this->router->getRoutes()->get('GET'))->partition(fn(Route $route): bool => $route->isFallback);
        $route = $first->concat($last)->first(fn(Route $route): bool => ($domain === null || $route->getDomain() === $domain) && $route->matches($request));

        return $route !== null && $route->getName() !== 'manual.document';
    }

    /**
     * Where a browser goes from an address.
     */
    private function addressFrom(string $current, string $path): string {
        $segments = [];

        foreach (explode('/', str_starts_with($path, '/') ? $path : dirname($current) . '/' . $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return '/' . implode('/', $segments);
    }

    /**
     * Links that may lead to a page: not to an image nor to a file to download.
     *
     * @return iterable<array{0: DOMElement, 1: string, 2: string}>
     */
    private function pageReferences(DOMDocument $dom, DocumentDescriptor $document): iterable {
        $folders = [$this->paths->mediaFolder() . '/', $this->paths->filesFolder() . '/'];

        foreach ($this->localReferences($dom, 'a', 'href') as $reference) {
            if (! Str::startsWith((string) $this->pathFromSource($reference[1], $document), $folders)) {
                yield $reference;
            }
        }
    }

    /**
     * @param  string  $suffix  Query and fragment of a link.
     */
    private function hasSection(DocumentDescriptor $document, string $suffix): bool {
        $anchor = rawurldecode((string) parse_url('x' . $suffix, PHP_URL_FRAGMENT));
        // Browsers read what comes after ":~:" as an instruction, such as a text to highlight.
        $anchor = explode(':~:', $anchor)[0];

        if (in_array($anchor, ['', 'top', 'manual-content'], strict: true)
            || in_array($anchor, array_column($document->headings, 'anchor'), strict: true)) {
            return true;
        }

        // Extensions and raw HTML may create other anchors.
        return preg_match('/\b(?:id|name)="' . preg_quote(e($anchor), '/') . '"/', $this->pageWithAnchors[$document] ??= $this->markdown->toHtml($document->markdown)) === 1;
    }

    /**
     * Images that do not exist in the images folder, the only one served, as written by the author.
     *
     * @return list<string>
     */
    public function missingImages(DocumentDescriptor $document): array {
        $missing = [];
        $dom = $this->dom($this->markdown->toHtml($document->markdown));

        foreach ($this->imageReferences($dom, $document) as [$node, , $written, , $path]) {
            $found = $this->media->find($path) ?? ($node->tagName === 'a' ? $this->media->findSubtitles($path) : null);

            if ($found === null || ! $this->media->hasExactName($path)) {
                $missing[$written] = $written;
            }
        }

        foreach ($dom->getElementsByTagName('img') as $image) {
            [$light, $written] = array_pad(explode('#dark=', $image->getAttribute('src'), 2), 2, null);

            if ($written !== null && $this->darkReference($light, $written, $document) === null) {
                $missing['#dark=' . $written] = '#dark=' . rawurldecode($written);
            }
        }

        $card = $this->cards->imagePath($document);

        if ($card !== null && ($this->media->find($card) === null || ! $this->media->hasExactName($card))) {
            $missing[$card] = (string) $document->frontMatter['image'];
        }

        return array_values($missing);
    }

    /**
     * What the page uses from the folders of the images and of the files.
     *
     * @return array{media: list<string>, files: list<string>}  Relative to the source folder.
     */
    public function usedFiles(DocumentDescriptor $document): array {
        $dom = $this->dom($this->markdown->toHtml($document->markdown));
        $media = array_filter([$this->cards->imagePath($document)]);
        $files = [];

        foreach ($this->imageReferences($dom, $document) as [, , , , $path]) {
            $media[] = $path;
        }

        foreach ($this->fileReferences($dom, $document) as [, , $path]) {
            $files[] = $path;
        }

        return [
            'media' => array_values(array_filter(array_unique($media), fn(string $path): bool => $this->media->find($path) !== null)),
            'files' => array_values(array_filter(array_unique($files), fn(string $path): bool => $this->files->find($path) !== null)),
        ];
    }

    /**
     * Files offered for download that do not exist, as written by the author.
     *
     * @return list<string>
     */
    public function missingFiles(DocumentDescriptor $document): array {
        $missing = [];

        foreach ($this->fileReferences($this->dom($this->markdown->toHtml($document->markdown)), $document) as [$written, , $path]) {
            if ($this->files->find($path) === null || ! $this->files->hasExactName($path)) {
                $missing[$written] = $written;
            }
        }

        return array_values($missing);
    }

    /**
     * Links, images, videos and blocks that point to the folder of the files.
     *
     * @return iterable<array{0: string, 1: string, 2: string, 3: Closure(string, bool): void}>  Path as written, suffix, path from the source folder and what changes the address, with whether the browser shows the file.
     */
    private function fileReferences(DOMDocument $dom, DocumentDescriptor $document): iterable {
        $folder = $this->paths->filesFolder() . '/';

        foreach (['a' => 'href', 'img' => 'src'] as $tag => $attribute) {
            foreach ($this->localReferences($dom, $tag, $attribute) as [$node, $path, $suffix]) {
                $resolved = $this->pathFromSource($path, $document);

                if ($resolved !== null && str_starts_with($resolved, $folder)) {
                    yield [$path, $suffix, $resolved, function (string $url, bool $opens) use ($node, $tag, $attribute): void {
                        $node->setAttribute($attribute, $url);

                        // Who opens a file does not lose the page. A zoom opens over it.
                        if ($opens && $tag === 'a' && ! $node->hasAttribute('data-manual-zoom')) {
                            $node->setAttribute('target', '_blank');
                            $node->setAttribute('rel', 'noopener');
                            $node->setAttribute('title', $node->getAttribute('title') ?: Str::ucfirst(ManualText::get('new_tab')));
                        }
                    }];
                }
            }
        }

        foreach (iterator_to_array($dom->getElementsByTagName('div')) as $block) {
            if ($block->getAttribute('data-manual-block') !== 'file') {
                continue;
            }

            $options = (array) json_decode($block->getAttribute('data-options'), true);
            $written = is_string($options['url'] ?? null) ? $options['url'] : '';

            if (preg_match('~^(@files?/[^?#]+)(.*)$~s', $written, $matches) && ($resolved = $this->pathFromSource(rawurldecode($matches[1]), $document)) !== null) {
                yield [$matches[1], $matches[2], $resolved, function (string $url) use ($block, $options, $resolved): void {
                    $block->setAttribute('data-options', (string) json_encode([...$options, 'url' => $url]));
                    $block->setAttribute('data-file', $resolved);
                }];
            }
        }
    }

    /**
     * Images and videos of the page, and links that point to their folder.
     *
     * @return iterable<array{0: DOMElement, 1: string, 2: string, 3: string, 4: string}>  Node, attribute, path as written, suffix and path from the source folder.
     */
    private function imageReferences(DOMDocument $dom, DocumentDescriptor $document): iterable {
        $folder = $this->paths->mediaFolder() . '/';
        $files = $this->paths->filesFolder() . '/';

        foreach (['img' => 'src', 'a' => 'href'] as $tag => $attribute) {
            foreach ($this->localReferences($dom, $tag, $attribute) as [$node, $path, $suffix]) {
                $resolved = $this->pathFromSource($path, $document);

                if ($resolved !== null && (str_starts_with($resolved, $files)
                    // The folder of the files may be inside this one, or around it.
                    ? str_starts_with($folder, $files) && str_starts_with($resolved, $folder)
                    : $tag === 'img' || str_starts_with($resolved, $folder))) {
                    yield [$node, $attribute, $path, $suffix, $resolved];
                }
            }
        }
    }

    /**
     * Path from the source folder of an image written in the page, or null when it is not in the manual.
     */
    private function imagePath(string $reference, DocumentDescriptor $document): ?string {
        return preg_match('~^(?:[a-z][a-z0-9+\-.]*:|//)~i', $reference) || ! preg_match('/^[^?#]+/', $reference, $matches)
            ? null
            : $this->pathFromSource(rawurldecode($matches[0]), $document);
    }

    private function pathFromSource(string $path, DocumentDescriptor $document): ?string {
        if (str_starts_with($path, '/') || preg_match('~^@(?:media|files?)/+$~', $path)) {
            return null;
        }

        $resolved = preg_match('~^@(media|files?)/+(.*)$~s', $path, $matches)
            ? ($matches[1] === 'media' ? $this->paths->mediaFolder() : $this->paths->filesFolder()) . '/' . $matches[2]
            : $this->resolveRelativePath($document, $path);

        return $resolved === '' ? null : $resolved;
    }

    /**
     * References without a scheme or host, split into the decoded path and the untouched
     * query and fragment. Markdown percent-encodes accents and spaces, file names do not.
     *
     * @return iterable<array{0: DOMElement, 1: string, 2: string}>
     */
    private function localReferences(DOMDocument $dom, string $tag, string $attribute): iterable {
        foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) {
            $reference = trim($node->getAttribute($attribute));

            if (preg_match('~^(?:[a-z][a-z0-9+\-.]*:|//)~i', $reference)
                || ! preg_match('/^([^?#]+)(.*)$/s', $reference, $matches)) {
                continue;
            }

            yield [$node, rawurldecode($matches[1]), $matches[2]];
        }
    }

    /**
     * A page that is not translated is found in the other languages, where the reader will see it.
     */
    private function resolveLinkedDocument(ManualManifest $manifest, DocumentDescriptor $document, string $path): ?DocumentDescriptor {
        $target = $this->linkedDocumentIn($manifest, $document, $path);

        if ($target !== null || $manifest->others === null) {
            return $target;
        }

        $target = $this->linkedDocumentIn($manifest->others, $document, $path);

        // The translation may have another file name and the same address.
        return $target === null ? null : $manifest->documentForRoute($target->routePath) ?? $target;
    }

    private function linkedDocumentIn(ManualManifest $manifest, DocumentDescriptor $document, string $path): ?DocumentDescriptor {
        $target = $this->resolveRelativePath($document, $path);

        if (str_ends_with(strtolower($path), '.md')) {
            return $manifest->documentForRelativePath($target);
        }

        if (str_starts_with($path, '/')) {
            return null;
        }

        return $manifest->documentForRelativePath($target . '.md')
            ?? $manifest->directoryIndexDocuments[$target]
            ?? $manifest->documentForRelativePath(ltrim($target . '/index.md', '/'))
            // With the address of the page, when it is not the one of the file.
            ?? (str_starts_with($path, '@/') ? $manifest->documentForRoute($target) : null);
    }

    /**
     * Resolves a path against the directory of the document, or the source root when it starts with "@/" or "/".
     */
    private function resolveRelativePath(DocumentDescriptor $document, string $path): string {
        return ManualPathResolver::normalizeRoutePath(
            preg_match('~^@?/~', $path) === 1 ? ltrim($path, '@') : $document->sourceDirectoryPath() . '/' . $path,
        );
    }

    private function dom(string $html): DOMDocument {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="manual-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_PARSEHUGE,
        );

        // Raw HTML, when allowed, may close the container early.
        $container = $dom->getElementsByTagName('div')->item(0);

        while ($container?->nextSibling !== null) {
            $container->appendChild($container->nextSibling);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }

    private function innerHtml(DOMNode $node): string {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument?->saveHTML($child) ?? '';
        }

        return $html;
    }
}
