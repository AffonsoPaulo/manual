<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Markdown;

use League\CommonMark\Node\Block\AbstractBlock;

/**
 * A "[/NAME]" with nothing to close.
 */
final class StrayBlockEnd extends AbstractBlock {
    public function __construct(
        public readonly string $name,
    ) {
        parent::__construct();
    }
}
