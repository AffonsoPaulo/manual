<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;
use Highlight\Highlighter;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\ManualManifest;
use ServeraCloud\Manual\Support\ManualText;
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

    private readonly Highlighter $highlighter;

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly ManualPathResolver $paths,
    ) {
        $this->highlighter = new Highlighter();
        // Guessing among every language is slow and unpredictable.
        $this->highlighter->setAutodetectLanguages(['bash', 'css', 'ini', 'javascript', 'json', 'php', 'sql', 'xml', 'yaml']);
    }

    public function render(DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator, ?Closure $imageUrlGenerator = null): string {
        $html = $this->markdown->toHtml($document->markdown);

        return $this->postProcessHtml($html, $document, $manifest, $urlGenerator, $imageUrlGenerator);
    }

    private function postProcessHtml(string $html, DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator, ?Closure $imageUrlGenerator): string {
        $dom = $this->dom($html);

        /** @var DOMElement|null $container */
        $container = $dom->getElementsByTagName('div')->item(0);

        if ($container === null) {
            return $html;
        }

        $this->addHeadingIds($dom);
        $this->highlightCodeBlocks($dom);
        $this->wrapTables($dom);
        $this->markCallouts($dom);
        $this->wrapFigures($dom);
        $this->rewriteInternalLinks($dom, $document, $manifest, $urlGenerator);

        if ($imageUrlGenerator !== null) {
            $this->rewriteImageSources($dom, $document, $imageUrlGenerator);
        }

        return $this->innerHtml($container);
    }

    private function addHeadingIds(DOMDocument $dom): void {
        $anchors = new HeadingAnchors();

        foreach ((new DOMXPath($dom))->query('//h1|//h2|//h3|//h4|//h5|//h6') ?: [] as $heading) {
            if ($heading instanceof DOMElement && trim($heading->textContent) !== '') {
                $heading->setAttribute('id', $anchors->allocate(trim($heading->textContent)));
            }
        }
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
            $wrapper->appendChild($pre);

            if ($written !== null) {
                $wrapper->setAttribute('data-language', $written);
            }
        }
    }

    /**
     * @return string|null  The language used, or null when the code was left as plain text.
     */
    private function highlight(DOMDocument $dom, DOMElement $code, ?string $written): ?string {
        $language = $written === null ? null : strtolower($written);

        if ($language !== null && array_key_exists($language, self::LANGUAGES)) {
            $language = self::LANGUAGES[$language];

            if ($language === null) {
                return null;
            }
        }

        try {
            $result = $language === null
                ? $this->highlighter->highlightAuto($code->textContent)
                : $this->highlighter->highlight($language, $code->textContent);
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

            $title = $dom->createElement('p');
            $title->setAttribute('class', 'manual-callout-title');
            $title->appendChild($dom->createTextNode(ManualText::get('callout_' . $type)));

            $quote->setAttribute('class', 'manual-callout manual-callout-' . $type);
            $quote->insertBefore($title, $paragraph);

            if (trim($paragraph->textContent) === '' && $paragraph->getElementsByTagName('*')->length === 0) {
                $quote->removeChild($paragraph);
            }
        }
    }

    /**
     * An image alone in its paragraph becomes a figure, captioned by the Markdown title.
     */
    private function wrapFigures(DOMDocument $dom): void {
        foreach (iterator_to_array($dom->getElementsByTagName('img')) as $image) {
            $image->setAttribute('loading', 'lazy');
            $paragraph = $image->parentNode;

            if (! $paragraph instanceof DOMElement || $paragraph->tagName !== 'p' || $paragraph->childNodes->length !== 1) {
                continue;
            }

            $figure = $dom->createElement('figure');
            $paragraph->parentNode?->replaceChild($figure, $paragraph);
            $figure->appendChild($image);

            if ($image->hasAttribute('title')) {
                $caption = $dom->createElement('figcaption');
                $caption->appendChild($dom->createTextNode($image->getAttribute('title')));
                $figure->appendChild($caption);
                $image->removeAttribute('title');
            }
        }
    }

    private function rewriteInternalLinks(DOMDocument $dom, DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator): void {
        foreach ($this->localReferences($dom, 'a', 'href') as [$node, $path, $suffix]) {
            $target = $this->resolveLinkedDocument($manifest, $document, $path);

            if ($target !== null) {
                $node->setAttribute('href', $urlGenerator($target->routePath) . $suffix);
            } elseif (str_ends_with(strtolower($path), '.md')) {
                $node->setAttribute('data-broken-link', '');
            }
        }
    }

    private function rewriteImageSources(DOMDocument $dom, DocumentDescriptor $document, Closure $imageUrlGenerator): void {
        foreach ($this->localReferences($dom, 'img', 'src') as [$node, $path, $suffix]) {
            if (str_starts_with($path, '/') || preg_match('~^@images?/+$~', $path)) {
                continue;
            }

            $resolved = preg_match('~^@images?/~', $path) ? $path : $this->resolveRelativePath($document, $path);

            if ($resolved !== '') {
                $node->setAttribute('src', $imageUrlGenerator($resolved) . $suffix);
            }
        }
    }

    /**
     * Links to Markdown files that do not exist, as written by the author.
     *
     * @return list<string>
     */
    public function brokenLinks(DocumentDescriptor $document, ManualManifest $manifest): array {
        $broken = [];

        foreach ($this->localReferences($this->dom($this->markdown->toHtml($document->markdown)), 'a', 'href') as [, $path]) {
            if (str_ends_with(strtolower($path), '.md') && $this->resolveLinkedDocument($manifest, $document, $path) === null) {
                $broken[$path] = $path;
            }
        }

        return array_values($broken);
    }

    /**
     * Images that do not exist in the images folder, the only one served, as written by the author.
     *
     * @return list<string>
     */
    public function missingImages(DocumentDescriptor $document): array {
        $missing = [];

        foreach ($this->localReferences($this->dom($this->markdown->toHtml($document->markdown)), 'img', 'src') as [, $path]) {
            if (! str_starts_with($path, '/') && ! $this->imageExists($document, $path)) {
                $missing[$path] = $path;
            }
        }

        return array_values($missing);
    }

    private function imageExists(DocumentDescriptor $document, string $path): bool {
        $folder = realpath($this->paths->imagesPath());
        $file = realpath(preg_match('~^@images?/+(.*)$~s', $path, $matches)
            ? $this->paths->imagesPath() . '/' . $matches[1]
            : $this->paths->sourcePath() . '/' . $this->resolveRelativePath($document, $path));

        return $folder !== false && $file !== false && is_file($file) && str_starts_with($file, $folder . DIRECTORY_SEPARATOR);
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

    private function resolveLinkedDocument(ManualManifest $manifest, DocumentDescriptor $document, string $path): ?DocumentDescriptor {
        $target = $this->resolveRelativePath($document, $path);

        if (str_ends_with(strtolower($path), '.md')) {
            return $manifest->documentForRelativePath($target);
        }

        if (str_starts_with($path, '/')) {
            return null;
        }

        return $manifest->documentForRelativePath($target . '.md')
            ?? $manifest->directoryIndexDocuments[$target]
            ?? null;
    }

    /**
     * Resolves a path against the directory of the document, or the source root when it starts with "/".
     */
    private function resolveRelativePath(DocumentDescriptor $document, string $path): string {
        $base = str_starts_with($path, '/') ? '' : $document->sourceDirectoryPath() . '/';

        return ManualPathResolver::normalizeRoutePath($base . $path);
    }

    private function dom(string $html): DOMDocument {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="manual-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_PARSEHUGE,
        );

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
