<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Services\Content\MarkdownText;
use Illuminate\Support\Str;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\Inline\Text;

/**
 * Gives every heading a unique id, in reading order. Runs on the syntax tree, so the page, the
 * table of contents and the search always share the same anchors.
 */
final class HeadingAnchors {
    /**
     * Element ids used by the page layout, which headings must not shadow.
     */
    private const array RESERVED = ['manual-content', 'manual-sidebar', 'manual-search-results', 'manual-shortcuts-title', 'manual-toc', 'manual-toc-label'];

    public function __invoke(DocumentParsedEvent $event): void {
        $headings = [];
        $used = array_fill_keys(self::RESERVED, true);
        $next = [];

        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof Heading) {
                continue;
            }

            // Ids set by the author, in the title or through an extension, are kept.
            $id = $node->data->get('attributes/id', null) ?? $this->takeId($node, $used);

            if (is_string($id) && $id !== '') {
                $used[$id] = true;
            } else {
                $headings[] = $node;
            }
        }

        foreach ($headings as $heading) {
            $text = MarkdownText::of($heading, withImages: false);

            if ($text === '') {
                continue;
            }

            $base = $this->slug($text);
            $anchor = $base;

            for ($suffix = $next[$base] ?? 2; isset($used[$anchor]); $suffix++) {
                $anchor = $base . '-' . $suffix;
                $next[$base] = $suffix + 1;
            }

            $used[$anchor] = true;
            $heading->data->set('attributes/id', $anchor);
        }
    }

    /**
     * "## Deadlines {#deadlines}", as Google Docs, Docusaurus and Pandoc write it. The link still works when the title changes.
     *
     * @param  array<string, true>  $used
     */
    private function takeId(Heading $heading, array $used): ?string {
        $end = $heading->lastChild();

        if (! $end instanceof Text || preg_match('/^(.*?)\s*\{#([^\s{}]+)\}\s*$/su', $end->getLiteral(), $matches) !== 1 || ($matches[1] === '' && $end->previous() === null)) {
            return null;
        }

        $end->setLiteral($matches[1]);

        // One that is taken, that belongs to the layout or that an address cannot have as it is gives place to the one
        // made from the title.
        if (isset($used[$matches[2]]) || preg_match('/^manual-(?:tab|search-result)-|[%\'"<>&]/', $matches[2]) === 1) {
            return null;
        }

        $heading->data->set('attributes/id', $matches[2]);

        return $matches[2];
    }

    private function slug(string $text): string {
        $slug = Str::slug($text);

        if ($slug === '') {
            // Scripts without a Latin transliteration keep their own characters.
            $slug = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($text)), '-');
        }

        return $slug === '' ? 'section' : $slug;
    }
}
