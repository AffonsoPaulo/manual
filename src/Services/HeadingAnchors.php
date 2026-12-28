<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Support\Str;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;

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

            // Ids set by the author, through an extension, are kept.
            $id = $node->data->get('attributes/id', null);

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

    private function slug(string $text): string {
        $slug = Str::slug($text);

        if ($slug === '') {
            // Scripts without a Latin transliteration keep their own characters.
            $slug = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($text)), '-');
        }

        return $slug === '' ? 'section' : $slug;
    }
}
