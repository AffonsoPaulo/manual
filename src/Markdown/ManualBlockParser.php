<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Parser\Block\AbstractBlockContinueParser;
use League\CommonMark\Parser\Block\BlockContinue;
use League\CommonMark\Parser\Block\BlockContinueParserInterface;
use League\CommonMark\Parser\Cursor;

final class ManualBlockParser extends AbstractBlockContinueParser {
    public function __construct(
        private readonly ManualBlock $block,
    ) {
    }

    public function getBlock(): ManualBlock {
        return $this->block;
    }

    public function isContainer(): bool {
        return true;
    }

    public function canContain(AbstractBlock $childBlock): bool {
        return true;
    }

    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): BlockContinue {
        $cursor->advanceToNextNonSpaceOrTab();

        if (! $cursor->isIndented()
            && preg_match(ManualBlockStartParser::CLOSING, $cursor->getRemainder(), $matches)
            && strtolower($matches[1]) === $this->block->name
            && $this->isInnermost($activeBlockParser->getBlock())) {
            $this->block->closed = true;

            return BlockContinue::finished();
        }

        // Nothing is consumed: the lines keep their own indentation.
        return BlockContinue::at(new Cursor($cursor->getLine()));
    }

    /**
     * "[/NOTE]" closes the last note, and means nothing inside a code block.
     */
    private function isInnermost(?AbstractBlock $active): bool {
        for ($node = $active; $node !== null && $node !== $this->block; $node = $node->parent()) {
            if ($node instanceof FencedCode || $node instanceof HtmlBlock || ($node instanceof ManualBlock && $node->name === $this->block->name)) {
                return false;
            }
        }

        return true;
    }
}
