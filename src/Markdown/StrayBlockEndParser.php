<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Markdown;

use League\CommonMark\Parser\Block\AbstractBlockContinueParser;
use League\CommonMark\Parser\Block\BlockContinue;
use League\CommonMark\Parser\Block\BlockContinueParserInterface;
use League\CommonMark\Parser\Cursor;

final class StrayBlockEndParser extends AbstractBlockContinueParser {
    public function __construct(
        private readonly StrayBlockEnd $block,
    ) {
    }

    public function getBlock(): StrayBlockEnd {
        return $this->block;
    }

    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): ?BlockContinue {
        return BlockContinue::none();
    }
}
