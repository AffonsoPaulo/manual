<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Text;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Markdown\ManualBlock;
use ServeraCloud\Manual\Markdown\StrayBlockEnd;
use ServeraCloud\Manual\Support\Suggestion;
use ServeraCloud\Manual\Support\Video;

/**
 * Blocks that will not appear as the author expects, with the line of each one.
 */
final class BlockChecker {
    private const array SOURCES = ['sections', 'pages', 'recent'];

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly BlockRenderer $blocks,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document): array {
        $warnings = [];

        foreach ($this->markdown->parse($document->markdown)->iterator() as $node) {
            $problems = match (true) {
                $node instanceof StrayBlockEnd => [sprintf('[/%s] closes a block that was not opened.', strtoupper($node->name))],
                $node instanceof ManualBlock => [$this->problem($node), ...$this->unknownOptions($node)],
                $node instanceof FencedCode => [$this->repeatedTab($node), $this->invalidMark($node)],
                $node instanceof Paragraph => [$this->unreadBlock($node)],
                default => [],
            };

            if (! $node instanceof AbstractBlock) {
                continue;
            }

            foreach (array_filter($problems) as $problem) {
                $warnings[] = sprintf('%s: %s', $document->placeOf((int) $node->getStartLine()), $problem);
            }
        }

        return $warnings;
    }

    /**
     * The choice of the reader is kept by the name of the tab.
     */
    private function repeatedTab(FencedCode $code): ?string {
        $name = $code->data->get('attributes/data-tab', null);

        for ($other = $code->previous(); $name !== null && $other instanceof FencedCode; $other = $other->previous()) {
            $tab = $other->data->get('attributes/data-tab', null);

            if ($tab === $name) {
                return $this->sameName($name);
            }

            if ($tab === null) {
                break;
            }
        }

        return null;
    }

    private function sameName(string $name): string {
        return sprintf('two tabs of the same group are named "%s". Give each one its own name.', $name);
    }

    private function invalidMark(FencedCode $code): ?string {
        $mark = $code->data->get('attributes/data-mark', null);
        $lines = substr_count(rtrim($code->getLiteral(), "\n"), "\n") + 1;

        if (! is_string($mark) || (preg_match('/^\s*\d+(?:-\d+)?(?:\s*,\s*\d+(?:-\d+)?)*\s*$/D', $mark) && max(array_map(intval(...), (array) preg_split('/\D+/', trim($mark)))) <= $lines)) {
            return null;
        }

        return sprintf('mark="%s" must have the numbers of lines of this code, which has %d, such as mark="2,4-6".', $mark, $lines);
    }

    /**
     * A line that looks like a block and appears as text.
     */
    private function unreadBlock(Paragraph $paragraph): ?string {
        $first = $paragraph->firstChild();

        if (! $first instanceof Text || ! preg_match('/^\s*\[!([a-z][\w-]*)/i', $first->getLiteral(), $matches)) {
            return null;
        }

        $name = strtolower($matches[1]);

        // "> [!NOTE]", as in GitHub.
        if ($paragraph->parent() instanceof BlockQuote && in_array($name, ManualBlock::CALLOUTS, strict: true) && preg_match('/^\s*\[!\w+\]\s*$/', $first->getLiteral())) {
            return null;
        }

        return ! isset(ManualBlock::OPTIONS[$name]) && $this->blocks->view($name) === null
            ? null
            : sprintf('[!%s] appears as text. A block must be alone in its line, with its options written as name="value".', strtoupper($name));
    }

    /**
     * @return list<string>
     */
    private function unknownOptions(ManualBlock $block): array {
        $known = ManualBlock::OPTIONS[$block->name] ?? null;

        if ($known === null || $this->blocks->isCustom($block->name)) {
            return [];
        }

        return array_values(array_map(
            fn(string $option): string => sprintf('"%s" does not exist in [!%s]', $option, strtoupper($block->name))
                . (Suggestion::sentence(Suggestion::closest($option, $known)) ?: ($known === [] ? ', which has no options.' : sprintf('. Use %s.', implode(', ', $known)))),
            array_diff(array_keys($block->options), $known),
        ));
    }

    private function problem(ManualBlock $block): ?string {
        $name = strtoupper($block->name);
        $source = $block->options['from'] ?? null;

        return match (true) {
            $block->name === 'include' => 'a file that is included cannot include another one.',
            $this->blocks->view($block->name) === null => sprintf('there is no block named [!%s]', $name)
                . (Suggestion::sentence(($closest = Suggestion::closest($block->name, array_keys(ManualBlock::OPTIONS))) === null ? null : '[!' . strtoupper($closest) . ']') ?: '.'),
            ! $block->closed && $block->needsContent() => sprintf('[!%s] was opened and never closed. Add [/%s] after its content.', $name, $name),
            $block->name === 'cards' && $source !== null && ! in_array($source, self::SOURCES, strict: true) => sprintf(
                '"from=%s" does not exist in [!CARDS]. Use %s.',
                $source,
                implode(', ', self::SOURCES),
            ),
            $block->name === 'video' => $this->videoProblem($block),
            $block->name === 'tabs' => $this->tabsProblem($block),
            $block->name === 'tab' => match (true) {
                ($block->options['title'] ?? '') === '' => '[!TAB] needs a name, such as [!TAB title="Windows"].',
                ! ($block->parent() instanceof ManualBlock && $block->parent()->name === 'tabs') => '[!TAB] only works between [!TABS] and [/TABS].',
                default => null,
            },
            default => null,
        };
    }

    private function videoProblem(ManualBlock $block): ?string {
        return match (true) {
            Video::from($block->options['url'] ?? '') === null => '[!VIDEO] needs the "url" of a video on YouTube or Vimeo, or of a file such as "/videos/tour.mp4".',
            ($block->options['title'] ?? '') === '' => '[!VIDEO] needs a "title" that says what the video shows, for those who cannot see it.',
            default => null,
        };
    }

    private function tabsProblem(ManualBlock $block): ?string {
        $names = [];

        foreach ($block->children() as $child) {
            if (! $child instanceof ManualBlock || $child->name !== 'tab') {
                return 'everything between [!TABS] and [/TABS] must be inside a [!TAB title="…"] and its [/TAB].';
            }

            $name = $child->options['title'] ?? '';

            if ($name !== '' && in_array($name, $names, strict: true)) {
                return $this->sameName($name);
            }

            $names[] = $name;
        }

        return $names === [] ? '[!TABS] has no [!TAB title="…"] inside.' : null;
    }
}
