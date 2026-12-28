<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\ManualManifest;
use ServeraCloud\Manual\Markdown\ManualBlock;
use ServeraCloud\Manual\Markdown\ManualSyntax;
use ServeraCloud\Manual\Markdown\StrayBlockEnd;
use ServeraCloud\Manual\Support\ManualIcon;
use ServeraCloud\Manual\Support\Suggestion;
use ServeraCloud\Manual\Support\Video;

/**
 * Blocks that will not appear as the author expects, with the line of each one.
 */
final class BlockChecker {
    private const array SOURCES = ['sections', 'pages', 'recent'];

    private const array CODE_OPTIONS = ['tab', 'mark', 'wrap'];

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly BlockRenderer $blocks,
        private readonly PageCards $cards,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document, ManualManifest $manifest): array {
        $warnings = [];
        $names = [];

        foreach ($this->markdown->parse($document->markdown)->iterator() as $node) {
            $problems = match (true) {
                $node instanceof StrayBlockEnd => [sprintf('[/%s] closes a block that was not opened.', strtoupper($node->name))],
                $node instanceof ManualBlock => [$this->problem($node), ...$this->unknownOptions($node), ...$this->invalidValues($node, $manifest)],
                $node instanceof FencedCode => [$this->repeatedTab($node, $names), $this->invalidMark($node), $this->unknownCodeOption($node)],
                $node instanceof Paragraph => [$this->unreadBlock($node)],
                $node instanceof Link => [$this->unknownMarker($node), $this->unknownIcon($node)],
                default => [],
            };

            foreach (array_filter($problems) as $problem) {
                $warnings[] = sprintf('%s: %s', $document->placeOf($this->line($node)), $problem);
            }
        }

        return $warnings;
    }

    private function line(Node $node): int {
        while (! $node instanceof AbstractBlock || $node->getStartLine() === null) {
            $node = $node->parent();

            if ($node === null) {
                return 1;
            }
        }

        return $node->getStartLine();
    }

    /**
     * "[!BUTON] [Text](page.md)". The ones that exist are not in the text anymore.
     */
    private function unknownMarker(Link $link): ?string {
        $before = $link->previous();

        if (! $before instanceof Text || ! preg_match('/\[!([a-z][\w-]*)[^\[\]]*\]\s*$/i', $before->getLiteral(), $matches)) {
            return null;
        }

        $closest = Suggestion::closest($matches[1], ManualSyntax::MARKERS);

        return in_array(strtolower($matches[1]), ManualSyntax::MARKERS, strict: true)
            ? sprintf('%s appears as text. Before a link, use [!BUTTON], [!BUTTON outline] or [!ICON name].', trim($matches[0]))
            : ($closest === null ? null : sprintf('%s appears as text', trim($matches[0])) . Suggestion::sentence('[!' . strtoupper($closest) . ']'));
    }

    private function unknownIcon(Link $link): ?string {
        $icon = $link->data->get('attributes/data-manual-icon', null);
        $style = $link->data->get('attributes/data-manual-button', '');

        return match (true) {
            is_string($icon) && ! ManualIcon::exists($icon) => sprintf('there is no icon named "%s"', $icon) . (Suggestion::sentence(Suggestion::closest($icon, ManualIcon::names())) ?: '. The names are in https://lucide.dev/icons.'),
            is_string($style) && $style !== 'outline' && ($closest = Suggestion::closest($style, ['outline'])) !== null => sprintf('"%s" does not exist in [!BUTTON]', $style) . Suggestion::sentence($closest),
            default => null,
        };
    }

    /**
     * The choice of the reader is kept by the name of the tab.
     *
     * @param  array<string, true>  $names  Tabs of the group so far.
     */
    private function repeatedTab(FencedCode $code, array &$names): ?string {
        $name = $code->data->get('attributes/data-tab', null);
        $previous = $code->previous();

        if (! $previous instanceof FencedCode || $previous->data->get('attributes/data-tab', null) === null) {
            $names = [];
        }

        $isRepeated = is_string($name) && isset($names[$name]);
        $names[(string) $name] = true;

        return $isRepeated ? $this->sameName($name) : null;
    }

    /**
     * Other tools have options of their own, so only what looks like one of ours is a mistake.
     */
    private function unknownCodeOption(FencedCode $code): ?string {
        $written = (string) preg_replace('/"[^"]*"/', '""', (string) $code->getInfo());

        foreach (preg_split('/\s+/', $written) ?: [] as $position => $word) {
            $name = explode('=', $word)[0];
            $isRead = preg_match('/^(?:(?:tab|mark)=.|wrap$)/', $word) === 1;

            if (($position > 0 || $name !== $word) && ! $isRead && (in_array($name, self::CODE_OPTIONS, strict: true) || Suggestion::closest($name, self::CODE_OPTIONS) !== null)) {
                return sprintf('"%s" does nothing in a block of code. Use tab="Name", mark="2,4-6" or wrap.', $name);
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
        foreach ($paragraph->children() as $child) {
            $startsLine = $child->previous() === null || $child->previous() instanceof Newline;
            $problem = $startsLine && $child instanceof Text ? $this->unreadLine($child->getLiteral(), $paragraph) : null;

            if ($problem !== null) {
                return $problem;
            }
        }

        return null;
    }

    private function unreadLine(string $line, Paragraph $paragraph): ?string {
        if (! preg_match('/^\s*\[!([a-z][\w-]*)/i', $line, $matches)) {
            return null;
        }

        $name = strtolower($matches[1]);

        // "> [!NOTE]", as in GitHub.
        if ($paragraph->parent() instanceof BlockQuote && in_array($name, ManualBlock::CALLOUTS, strict: true) && preg_match('/^\s*\[!\w+\]\s*$/', $line)) {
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

    /**
     * @return list<string>
     */
    private function invalidValues(ManualBlock $block, ManualManifest $manifest): array {
        if (! isset(ManualBlock::OPTIONS[$block->name]) || $this->blocks->isCustom($block->name)) {
            return [];
        }

        $problems = [];

        foreach (array_intersect_key($block->options, ManualBlock::VALUES, array_flip(ManualBlock::OPTIONS[$block->name])) as $option => $value) {
            if (! in_array($value, explode('|', ManualBlock::VALUES[$option]), strict: true)) {
                $problems[] = sprintf('%s="%s" does not exist in [!%s]. Use %s.', $option, $value, strtoupper($block->name), str_replace('|', ', ', ManualBlock::VALUES[$option]));
            }
        }

        if ($block->name === 'cards' && ! ctype_digit($block->options['limit'] ?? '1')) {
            $problems[] = sprintf('limit="%s" in [!CARDS] must be a number.', $block->options['limit']);
        }

        if ($block->name !== 'cards' || ($block->options['from'] ?? null) !== 'sections') {
            return $problems;
        }

        // Also the ones that this reader cannot open.
        $sections = $this->cards->sectionNames($manifest->without([]));

        foreach (['only', 'except'] as $option) {
            foreach (array_filter(array_map(trim(...), explode(',', $block->options[$option] ?? ''))) as $name) {
                if (! in_array($name, array_merge(...$sections), strict: true)) {
                    $problems[] = sprintf('there is no section named "%s", in the "%s" of [!CARDS]', $name, $option)
                        . (Suggestion::sentence(Suggestion::closest($name, array_column($sections, 0))) ?: ($sections === [] ? '.' : sprintf('. Use %s.', implode(', ', array_column($sections, 0)))));
                }
            }
        }

        return $problems;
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
            Video::from((string) preg_replace('~^@files?/~', '/', $block->options['url'] ?? '')) === null => '[!VIDEO] needs the "url" of a video on YouTube or Vimeo, or of a file such as "@file/tour.mp4".',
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
