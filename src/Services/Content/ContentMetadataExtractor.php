<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Content;

use AffonsoPaulo\Manual\Data\Heading;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownEngine;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownRenderer;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading as HeadingNode;

/**
 * Reads headings and searchable text from the same syntax tree used to render the page.
 */
final class ContentMetadataExtractor {
    public function __construct(
        private readonly MarkdownEngine $markdown,
    ) {
    }

    /**
     * The text has a mark in front of each heading, removed by SearchIndexer.
     *
     * @return array{headings: list<Heading>, plainText: string}
     */
    public function extract(string $markdown): array {
        $document = $this->markdown->parse($markdown);
        $headings = [];

        foreach ($document->iterator() as $node) {
            if (! $node instanceof HeadingNode) {
                continue;
            }

            $text = MarkdownText::headingOf($node);

            if ($text !== '') {
                $headings[] = new Heading($node->getLevel(), $text, (string) $node->data->get('attributes/id'));
            }
        }

        $plainText = (string) preg_replace(MarkdownRenderer::CALLOUT_PATTERN, ' ', MarkdownText::withMarks($document));

        return ['headings' => $headings, 'plainText' => MarkdownText::collapse($plainText)];
    }
}
