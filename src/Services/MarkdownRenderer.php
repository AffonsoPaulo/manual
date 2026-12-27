<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Highlight\Highlighter;
use Illuminate\Support\Str;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\ManualManifest;
use Throwable;

final class MarkdownRenderer {
    private readonly GithubFlavoredMarkdownConverter $converter;

    private readonly Highlighter $highlighter;

    public function __construct() {
        $this->converter = self::converter();

        $this->highlighter = new Highlighter();
    }

    /**
     * The single Markdown configuration, shared with the metadata extractor.
     */
    public static function converter(): GithubFlavoredMarkdownConverter {
        return new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
        ]);
    }

    public function render(DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator, ?Closure $imageUrlGenerator = null): string {
        $html = (string) $this->converter->convert($document->markdown);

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
        $this->rewriteInternalLinks($dom, $document, $manifest, $urlGenerator);

        if ($imageUrlGenerator !== null) {
            $this->rewriteImageSources($dom, $document, $imageUrlGenerator);
        }

        return $this->innerHtml($container);
    }

    private function addHeadingIds(DOMDocument $dom): void {
        $anchors = new HeadingAnchors();

        foreach ((new DOMXPath($dom))->query('//h1|//h2|//h3|//h4|//h5|//h6') ?: [] as $heading) {
            if ($heading instanceof DOMElement) {
                $heading->setAttribute('id', $anchors->allocate(trim($heading->textContent)));
            }
        }
    }

    private function highlightCodeBlocks(DOMDocument $dom): void {
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//pre/code');

        if ($nodes === false) {
            return;
        }

        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $code = $node->textContent;
            $language = $this->languageFromClass($node->getAttribute('class'));

            try {
                $result = $language !== null
                    ? $this->highlighter->highlight($language, $code)
                    : $this->highlighter->highlightAuto($code);

                $fragment = $dom->createDocumentFragment();

                // Control characters are not valid XML; such blocks stay without highlighting.
                if (@$fragment->appendXML($result->value)) {
                    $node->textContent = '';
                    $node->appendChild($fragment);
                }

                $classes = array_filter([
                    $node->getAttribute('class'),
                    'hljs',
                    $result->language ? 'language-' . $result->language : null,
                ]);

                $node->setAttribute('class', implode(' ', array_unique($classes)));
            } catch (Throwable) {
                $classes = array_filter([$node->getAttribute('class'), 'hljs']);
                $node->setAttribute('class', implode(' ', array_unique($classes)));
            }

            if ($node->parentNode instanceof DOMElement) {
                $classes = array_filter([$node->parentNode->getAttribute('class'), 'manual-code-block']);
                $node->parentNode->setAttribute('class', implode(' ', array_unique($classes)));
            }
        }
    }

    private function wrapTables(DOMDocument $dom): void {
        $tables = iterator_to_array($dom->getElementsByTagName('table'));

        foreach ($tables as $table) {
            $wrapper = $dom->createElement('div');
            $wrapper->setAttribute('class', 'manual-table-wrap');
            $table->parentNode?->insertBefore($wrapper, $table);
            $wrapper->appendChild($table);
        }
    }

    private function rewriteInternalLinks(DOMDocument $dom, DocumentDescriptor $document, ManualManifest $manifest, Closure $urlGenerator): void {
        foreach ($this->localReferences($dom, 'a', 'href') as [$node, $path, $suffix]) {
            $target = $this->resolveLinkedDocument($manifest, $document, $path);

            if ($target !== null) {
                $node->setAttribute('href', $urlGenerator($target->routePath) . $suffix);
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

        foreach ($this->localReferences($this->dom((string) $this->converter->convert($document->markdown)), 'a', 'href') as [, $path]) {
            if (str_ends_with(strtolower($path), '.md') && $this->resolveLinkedDocument($manifest, $document, $path) === null) {
                $broken[$path] = $path;
            }
        }

        return array_values($broken);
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

    private function languageFromClass(string $classList): ?string {
        foreach (preg_split('/\s+/', trim($classList)) ?: [] as $className) {
            if (str_starts_with($className, 'language-')) {
                return substr($className, 9);
            }

            if (str_starts_with($className, 'lang-')) {
                return substr($className, 5);
            }
        }

        return null;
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
