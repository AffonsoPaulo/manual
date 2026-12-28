<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Markdown;

use League\CommonMark\Node\Block\AbstractBlock;

/**
 * A block such as "[!CARDS columns=2]", up to its "[/CARDS]".
 */
final class ManualBlock extends AbstractBlock {
    public const array CALLOUTS = ['note', 'tip', 'important', 'warning', 'caution'];

    /** False for the ones that take a single line, and for those someone forgot to close. */
    public bool $closed = false;

    /**
     * @param  string  $name  In lower case, which is also the name of the view.
     * @param  array<string, string>  $options
     */
    public function __construct(
        public readonly string $name,
        public readonly array $options = [],
    ) {
        parent::__construct();
    }

    public function needsContent(): bool {
        return in_array($this->name, ['hero', 'aside', ...self::CALLOUTS], strict: true)
            || ($this->name === 'cards' && ! isset($this->options['from']));
    }
}
