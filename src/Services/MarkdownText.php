<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;

/**
 * Readable text of a node of the syntax tree, in a single line.
 */
final class MarkdownText {
    public static function of(Node $node, bool $withImages = true): string {
        return self::collapse(self::collect($node, $withImages));
    }

    public static function collapse(string $text): string {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function collect(Node $node, bool $withImages): string {
        if ($node instanceof HtmlBlock || $node instanceof HtmlInline) {
            return ''; // Tags are not text.
        }

        if ($node instanceof Image && ! $withImages) {
            return '';
        }

        if ($node instanceof Newline) {
            return ' ';
        }

        $text = $node instanceof StringContainerInterface ? $node->getLiteral() : '';

        foreach ($node->children() as $child) {
            $text .= self::collect($child, $withImages);
        }

        return $node instanceof AbstractBlock ? $text . ' ' : $text;
    }
}
