<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Parser\Block\BlockStart;
use League\CommonMark\Parser\Block\BlockStartParserInterface;
use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\MarkdownParserStateInterface;

final class ManualBlockStartParser implements BlockStartParserInterface {
    private const string OPTION = '([\w-]+)=(?:"([^"]*)"|([^\s"\]]+))';

    private const string OPENING = '/^\[!([a-z][\w-]*)((?:\s+' . self::OPTION . ')*)\s*\]\s*$/iD';

    public const string CLOSING = '/^\[\/([a-z][\w-]*)\]\s*$/iD';

    /** @var array<string, true> Names that the page closes somewhere. */
    private array $closings = [];

    /**
     * The other blocks take a single line. Kept open until the end of the page, each one would be inside the one before.
     */
    public function readClosings(string $markdown): void {
        preg_match_all('~\[/([a-z][\w-]*)\]~i', $markdown, $matches);
        $this->closings = array_fill_keys(array_map(strtolower(...), $matches[1]), true);
    }

    public function tryStart(Cursor $cursor, MarkdownParserStateInterface $parserState): ?BlockStart {
        if ($cursor->isIndented()) {
            return BlockStart::none();
        }

        $cursor->advanceToNextNonSpaceOrTab();
        $line = $cursor->getRemainder();

        if (preg_match(self::CLOSING, $line, $matches)) {
            $cursor->advanceToEnd();

            return BlockStart::of(new StrayBlockEndParser(new StrayBlockEnd(strtolower($matches[1]))))->at($cursor);
        }

        if (! preg_match(self::OPENING, $line, $matches)) {
            return BlockStart::none();
        }

        $name = strtolower($matches[1]);

        // The callouts of GitHub, "> [!NOTE]", end with the quote.
        if (in_array($name, ManualBlock::CALLOUTS, strict: true)
            && $parserState->getLastMatchedBlockParser()->getBlock() instanceof BlockQuote) {
            return BlockStart::none();
        }

        preg_match_all('/' . self::OPTION . '/', $matches[2], $options, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $cursor->advanceToEnd();

        return BlockStart::of(new ManualBlockParser(new ManualBlock(
            $name,
            array_column(array_map(fn(array $option): array => [strtolower((string) $option[1]), (string) ($option[2] ?? $option[3])], $options), 1, 0),
        ), isset($this->closings[$name])))->at($cursor);
    }
}
