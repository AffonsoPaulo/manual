<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\Heading as HeadingNode;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\MarkdownParser;
use ServeraCloud\Manual\Data\Heading;

/**
 * Reads headings and searchable text from the same syntax tree used to render the page.
 */
final class ContentMetadataExtractor {
    private readonly MarkdownParser $parser;

    public function __construct() {
        $this->parser = new MarkdownParser(MarkdownRenderer::converter()->getEnvironment());
    }

    /**
     * @return array{headings: list<Heading>, plainText: string}
     */
    public function extract(string $markdown): array {
        $document = $this->parser->parse($markdown);
        $anchors = new HeadingAnchors();
        $headings = [];

        foreach ($document->iterator() as $node) {
            if (! $node instanceof HeadingNode) {
                continue;
            }

            $text = $this->text($node);

            if ($text !== '') {
                $headings[] = new Heading($node->getLevel(), $text, $anchors->allocate($text));
            }
        }

        return ['headings' => $headings, 'plainText' => $this->text($document)];
    }

    private function text(Node $node): string {
        return trim((string) preg_replace('/\s+/u', ' ', $this->collect($node)));
    }

    private function collect(Node $node): string {
        if ($node instanceof HtmlBlock || $node instanceof HtmlInline) {
            return ''; // Raw HTML is stripped from the rendered page as well.
        }

        if ($node instanceof Newline) {
            return ' ';
        }

        $text = $node instanceof StringContainerInterface ? $node->getLiteral() : '';

        foreach ($node->children() as $child) {
            $text .= $this->collect($child);
        }

        return $node instanceof AbstractBlock ? $text . ' ' : $text;
    }
}
