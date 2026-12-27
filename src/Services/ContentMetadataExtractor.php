<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\Heading as HeadingNode;
use ServeraCloud\Manual\Data\Heading;

/**
 * Reads headings and searchable text from the same syntax tree used to render the page.
 */
final class ContentMetadataExtractor {
    public function __construct(
        private readonly MarkdownEngine $markdown,
    ) {
    }

    /**
     * @return array{headings: list<Heading>, plainText: string}
     */
    public function extract(string $markdown): array {
        $document = $this->markdown->parse($markdown);
        $headings = [];

        foreach ($document->iterator() as $node) {
            if (! $node instanceof HeadingNode) {
                continue;
            }

            $text = MarkdownText::of($node, withImages: false);

            if ($text !== '') {
                $headings[] = new Heading($node->getLevel(), $text, (string) $node->data->get('attributes/id'));
            }
        }

        $plainText = (string) preg_replace(MarkdownRenderer::CALLOUT_PATTERN, ' ', MarkdownText::of($document));

        return ['headings' => $headings, 'plainText' => MarkdownText::collapse($plainText)];
    }
}
