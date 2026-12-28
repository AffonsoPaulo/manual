<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Content;

use AffonsoPaulo\Manual\Markdown\ManualBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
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
    /** A control character, which no one writes. */
    public const string HEADING_MARK = "\x1E";

    public static function of(Node $node, bool $withImages = true): string {
        return self::collapse(self::collect($node, $withImages));
    }

    public static function headingOf(Heading $heading): string {
        return self::of($heading, withImages: false);
    }

    /**
     * The text with a mark where each heading starts.
     */
    public static function withMarks(Node $node): string {
        return self::collapse(self::collect($node, withImages: true, withMarks: true));
    }

    public static function collapse(string $text): string {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function collect(Node $node, bool $withImages, bool $withMarks = false): string {
        if ($node instanceof HtmlBlock || $node instanceof HtmlInline) {
            // Tags are not text, but one of them separates words.
            return $node instanceof HtmlInline && preg_match('/^<br\b/i', $node->getLiteral()) ? ' ' : '';
        }

        if ($node instanceof Image && ! $withImages) {
            return '';
        }

        if ($node instanceof Newline) {
            return ' ';
        }

        $text = $node instanceof StringContainerInterface ? str_replace(self::HEADING_MARK, '', $node->getLiteral()) : '';

        if ($withMarks && $node instanceof Heading && self::headingOf($node) !== '') {
            $text = self::HEADING_MARK;
        }

        if ($node instanceof ManualBlock && isset($node->options['title'])) {
            $text .= $node->options['title'] . ' ';
        }

        foreach ($node->children() as $child) {
            $text .= self::collect($child, $withImages, $withMarks);
        }

        return $node instanceof AbstractBlock ? $text . ' ' : $text;
    }
}
