<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Markdown;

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
        private readonly bool $hasEnd = true,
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

    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): ?BlockContinue {
        if (! $this->hasEnd) {
            return BlockContinue::none();
        }

        $start = clone $cursor;
        $cursor->advanceToNextNonSpaceOrTab();

        if (! $cursor->isIndented()
            && preg_match(ManualBlockStartParser::CLOSING, $cursor->getRemainder(), $matches)
            && strtolower($matches[1]) === $this->block->name
            && $this->isInnermost($this->openNode($activeBlockParser, $start))) {
            $this->block->closed = true;

            return BlockContinue::finished();
        }

        // Nothing more is consumed: the lines keep the indentation they have inside the list or quote.
        return BlockContinue::at($start);
    }

    /**
     * The block that receives the line. A comment that ended in the line above is still the active one, and the
     * tags that Markdown keeps open until a blank line do not hide the end of the block that contains them.
     */
    private function openNode(BlockContinueParserInterface $active, Cursor $line): ?AbstractBlock {
        $node = $active->getBlock();

        return $node instanceof HtmlBlock
            && ($node->getType() >= HtmlBlock::TYPE_6_BLOCK_ELEMENT || $active->tryContinue(clone $line, $active) === null)
                ? $node->parent()
                : $node;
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
