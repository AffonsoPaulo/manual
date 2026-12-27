<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\Heading as HeadingNode;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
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
        $anchors = new HeadingAnchors();
        $headings = [];

        foreach ($document->iterator() as $node) {
            if (! $node instanceof HeadingNode) {
                continue;
            }

            // Same text as the rendered heading, so both produce the same anchor.
            $text = $this->collapse($this->collect($node, withImages: false));

            if ($text !== '') {
                $headings[] = new Heading($node->getLevel(), $text, $anchors->allocate($text));
            }
        }

        $plainText = (string) preg_replace(MarkdownRenderer::CALLOUT_PATTERN, ' ', $this->collect($document, withImages: true));

        return ['headings' => $headings, 'plainText' => $this->collapse($plainText)];
    }

    private function collapse(string $text): string {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function collect(Node $node, bool $withImages): string {
        if ($node instanceof HtmlBlock || $node instanceof HtmlInline) {
            return ''; // Raw HTML is stripped from the rendered page as well.
        }

        if ($node instanceof Image && ! $withImages) {
            return '';
        }

        if ($node instanceof Newline) {
            return ' ';
        }

        $text = $node instanceof StringContainerInterface ? $node->getLiteral() : '';

        foreach ($node->children() as $child) {
            $text .= $this->collect($child, $withImages);
        }

        return $node instanceof AbstractBlock ? $text . ' ' : $text;
    }
}
