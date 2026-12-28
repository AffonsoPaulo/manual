<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Markdown;

use League\CommonMark\Node\Block\AbstractBlock;

/**
 * A block such as "[!CARDS columns=2]", up to its "[/CARDS]".
 */
final class ManualBlock extends AbstractBlock {
    public const array CALLOUTS = ['note', 'tip', 'important', 'warning', 'caution'];

    /** Of the blocks that come with the manual. The view of any other block decides its own. */
    public const array OPTIONS = [
        'aside' => [],
        'cards' => ['from', 'only', 'except', 'limit', 'columns', 'icons', 'descriptions'],
        'caution' => ['title'],
        'continue' => ['title', 'icons', 'descriptions'],
        'details' => ['title'],
        'file' => ['url', 'title'],
        'hero' => ['align'],
        'important' => ['title'],
        'include' => ['file'],
        'note' => ['title'],
        'tab' => ['title'],
        'tabs' => [],
        'tip' => ['title'],
        'video' => ['url', 'title'],
        'warning' => ['title'],
    ];

    /** Options that only accept some values. The others accept any text. */
    public const array VALUES = [
        'align' => 'center',
        'columns' => '1|2|3|4',
        'descriptions' => 'true|false',
        'icons' => 'true|false',
    ];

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
        return in_array($this->name, ['hero', 'aside', 'details', 'tabs', 'tab', ...self::CALLOUTS], strict: true)
            || ($this->name === 'cards' && ! isset($this->options['from']));
    }
}
