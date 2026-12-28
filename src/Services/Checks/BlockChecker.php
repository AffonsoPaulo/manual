<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Checks;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Markdown\ManualBlock;
use AffonsoPaulo\Manual\Markdown\ManualSyntax;
use AffonsoPaulo\Manual\Markdown\StrayBlockEnd;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Services\Rendering\BlockRenderer;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownEngine;
use AffonsoPaulo\Manual\Services\Rendering\PageCards;
use AffonsoPaulo\Manual\Support\FileCard;
use AffonsoPaulo\Manual\Support\ManualIcon;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\NumberedName;
use AffonsoPaulo\Manual\Support\Suggestion;
use AffonsoPaulo\Manual\Support\Video;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Str;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\CommonMark\Node\Block\ThematicBreak;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableRow;
use League\CommonMark\Node\Block\AbstractBlock;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;

/**
 * Blocks that will not appear as the author expects, with the line of each one.
 */
final class BlockChecker {
    /** What an image cannot show, and [!FILE] can. */
    public const string NOT_AN_IMAGE = '^[^?#]*\.(?:pdf|docx?|odt|xlsx?|ods|csv|pptx?|odp|zip|rar|7z|mp3|wav|m4a|flac)(?:[?#]|$)';

    private const array SOURCES = ['sections', 'pages', 'recent'];

    private const array CODE_OPTIONS = ['tab', 'mark', 'wrap'];

    /** Names in Portuguese, too far from the ones in English to look like a typing mistake. Without accents. */
    private const array TRANSLATED = [
        'nota' => 'note', 'observacao' => 'note', 'dica' => 'tip', 'importante' => 'important', 'atencao' => 'warning', 'aviso' => 'warning',
        'cuidado' => 'caution', 'perigo' => 'caution', 'detalhes' => 'details', 'pergunta' => 'details', 'abas' => 'tabs', 'aba' => 'tab',
        'cartoes' => 'cards', 'continuar' => 'continue', 'incluir' => 'include', 'botao' => 'button', 'icone' => 'icon', 'arquivo' => 'file',
    ];

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly BlockRenderer $blocks,
        private readonly PageCards $cards,
        private readonly ManualPathResolver $paths,
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document, ManualManifest $manifest): array {
        $warnings = [];
        $names = [];
        $titles = 0;
        $lines = explode("\n", $document->markdown);

        foreach ($this->markdown->parse($document->markdown)->iterator() as $node) {
            $byLine = match (true) {
                $node instanceof Table => $this->lostCells($node, $lines),
                $node instanceof Paragraph => $this->unreadMarks($node, $lines),
                default => [],
            };

            foreach ($byLine as $line => $problem) {
                $warnings[] = sprintf('%s: %s', $document->placeOf($line), $problem);
            }

            $problems = match (true) {
                $node instanceof StrayBlockEnd => [sprintf('[/%s] closes a block that was not opened.', strtoupper($node->name))],
                $node instanceof ManualBlock => [$this->problem($node), ...$this->unknownOptions($node), ...$this->invalidValues($node, $manifest)],
                $node instanceof FencedCode => [$this->repeatedTab($node, $names), $this->invalidMark($node), $this->unknownCodeOption($node)],
                // With "\[!", appearing as text is what the author wants.
                $node instanceof Paragraph => [$this->isEscaped($node, $lines) ? null : $this->unreadBlock($node), $this->brokenAddress($node), $this->unreadBold($node)],
                $node instanceof HtmlInline, $node instanceof HtmlBlock => [$this->removedHtml($node)],
                $node instanceof Text => [$this->unknownHelper($node->getLiteral())],
                $node instanceof Heading => [
                    $this->misplacedSettings($node),
                    $node->getLevel() === 1 && ++$titles === 2 ? 'a page has only one title with "#". Write the others with "##", or the outline leaves them out.' : null,
                ],
                $node instanceof Image => [$this->fileOfTheComputer($node->getUrl()), $this->withoutAddress($node), $this->notAnImage($node), $this->videoProblem($node)],
                $node instanceof Link => [$this->fileOfTheComputer($node->getUrl()), $this->withoutAddress($node), $this->isEscaped($node->parent(), $lines) ? null : $this->unknownMarker($node), $this->unknownIcon($node)],
                default => [],
            };

            foreach (array_filter($problems) as $problem) {
                $warnings[] = sprintf('%s: %s', $document->placeOf($this->line($node)), $problem);
            }
        }

        return array_values(array_unique($warnings));
    }

    /**
     * "Type <name>", where the name is not a tag for who wrote it.
     */
    private function removedHtml(HtmlInline|HtmlBlock $node): ?string {
        if (($this->config->get('manual.markdown.options.html_input') ?? 'strip') !== 'strip' || preg_match('/^\s*(<([a-z][^\s\/>]*)[^>]*>)/i', $node->getLiteral(), $matches) !== 1) {
            return null;
        }

        $tag = strtolower($matches[2]);

        return sprintf('"%s" does not appear, because HTML is removed. ', $matches[1]) . match (true) {
            $tag === 'br' && $this->isInCell($node) => 'A table cell has only one line.',
            $tag === 'br' => 'To break the line, end it with "\\".',
            $tag === 'img' => 'Write ![Description](@media/name.png).',
            $tag === 'video' => 'Write ![What it shows](@media/tour.mp4).',
            $tag === 'table' => 'Write the table with "|", as in Markdown.',
            $tag === 'details' => 'Write [!DETAILS title="Question"] … [/DETAILS].',
            $node instanceof HtmlBlock => 'The text next to it does not appear either. Leave only the text, or put it between backticks to show the tag.',
            default => 'To show it, put it between backticks.',
        };
    }

    private function isInCell(Node $node): bool {
        while ($node !== null && ! $node instanceof TableCell) {
            $node = $node->parent();
        }

        return $node !== null;
    }

    /**
     * What Markdown shows as it was typed, because a space or a line is missing.
     *
     * @param  list<string>  $lines  Of the page.
     * @return array<int, string>  By line.
     */
    private function unreadMarks(Paragraph $paragraph, array $lines): array {
        $start = (int) $paragraph->getStartLine();
        $written = array_map(fn(string $line): string => ltrim($line, " \t>"), $start === 0 ? [] : array_slice($lines, $start - 1, (int) $paragraph->getEndLine() - $start + 1));
        $problems = [];

        foreach ($written as $index => $line) {
            $foreign = $this->foreignMark((string) preg_replace('/(`+)(?!`).*?(?<!`)\1(?!`)/', '', $line));

            if ($foreign !== null) {
                $problems[$start + $index] = $foreign;
            }

            if (preg_match('/^(?:(?:[-*+]|\d{1,9}[.)])[ \t]+(\[(?! \]|[xX]\])[\s\x{A0}]*[xX]?[\s\x{A0}]*\])|-(\[[ xX]?\]))[ \t]+\S/u', $line, $matches) === 1) {
                $box = $matches[2] ?? $matches[1];
                $problems[$start + $index] = sprintf('"%s" does not make a checkbox. Write "- [%s] "%s.', isset($matches[2]) ? '-' . $box : $box, stripos($box, 'x') === false ? ' ' : 'x', str_contains($box, "\u{A0}") ? ', with a common space' : '');
            }

            // "#suporte" may be a channel and "-5" a number.
            if (preg_match('/^(#(?=\p{Lu})(?!\S*\d|[A-F]{3,8}\b)|#{2,6}(?=\p{L})|-(?=\p{L}{2})|\d{1,2}\.(?=\p{Lu}\p{Ll}))/u', $line, $matches) === 1) {
                $problems[$start + $index] = sprintf('"%s" appears as text. Add a space after "%s".', mb_strimwidth($line, 0, 40, '…'), $matches[1]);
            }
        }

        // Two lines with cells, which may come right below a text or above the line that closes the block.
        $rows = preg_grep('/^\|.*\|\s*$/', $written) ?: [];
        $first = array_keys(array_filter($rows, fn(int $index): bool => isset($rows[$index + 1]), ARRAY_FILTER_USE_KEY))[0] ?? null;

        if ($first !== null) {
            $problems[$start + $first] = sprintf(
                'the table appears as text. %s "|%s".',
                preg_match('/^[|:\s-]+$/', $written[$first + 1]) === 1 ? 'Its second line must be' : 'Below its first line, add',
                str_repeat(' --- |', max(1, substr_count($written[$first], '|') - 1)),
            );
        }

        return $problems;
    }

    /**
     * What only works in Obsidian, Docusaurus or MkDocs, and what Word calls a list.
     */
    private function foreignMark(string $line): ?string {
        return match (true) {
            preg_match('/!\[\[([^\[\]|\n]+)[^\[\]\n]*\]\]/', $line, $matches) === 1 => sprintf('"%s" appears as text. Write ![Description](%s).', $matches[0], str_contains($matches[1], ' ') ? '<@media/' . basename($matches[1]) . '>' : '@media/' . basename($matches[1])),
            preg_match('/(?<!\\\\)\[\[(?=[^\s\[\]])[^\[\]\n]+\]\](?![(\[])/', $line, $matches) === 1 => sprintf('"%s" appears as text. Write [Text](page.md).', $matches[0]),
            preg_match('/^(?::::[ \t]*|!!![ \t]+)(\p{L}+)/iu', $line, $matches) === 1 => sprintf('"%1$s" appears as text. Write [!%2$s] … [/%2$s].', $matches[0], strtoupper(in_array(strtolower($matches[1]), ManualBlock::CALLOUTS, strict: true) ? $matches[1] : 'note')),
            preg_match('/(?<![\]\\\\])(\[(?![ xX]\])[^\[\]]+\]) \((?:[^()\s]+\.md(?:#[^()\s]*)?|https?:\/\/[^()\s]+|@(?:media|files?)\/[^()]+)\)/', $line, $matches) === 1 => sprintf('%s is not a link. Remove the space between "]" and "(".', $matches[1]),
            preg_match('/^[•·▪◦][\s\x{A0}]*[\p{L}\p{N}]/u', $line) === 1 => sprintf('"%s" does not start a list. Write "-" and a space.', mb_substr($line, 0, 1)),
            default => null,
        };
    }

    private function unreadBold(Paragraph $paragraph): ?string {
        foreach ($paragraph->children() as $child) {
            if ($child instanceof Text && preg_match('/(?<!\S)\*\* [^*]*\*\*|\*\*[^\s*][^*]* \*\*(?!\S)/', $child->getLiteral(), $matches) === 1) {
                return sprintf('"%s" appears as text. Remove the spaces beside "**", on the inside.', mb_strimwidth($matches[0], 0, 40, '…'));
            }
        }

        return null;
    }

    /**
     * The ones that exist are already an address here.
     */
    private function unknownHelper(string $text): ?string {
        return preg_match('/\{\{\s*(\w+)\(/', $text, $matches) === 1
            ? sprintf('{{ %s() }} appears as text. In a page, only route(), doc() and doc_public() work.', $matches[1])
            : null;
    }

    /**
     * "draft: true" between two lines, but below the title.
     */
    private function misplacedSettings(Heading $heading): ?string {
        return $heading->previous() instanceof ThematicBreak && preg_match('/^(' . implode('|', FrontMatterParser::FIELDS) . '): /m', StringContainerHelper::getChildText($heading), $matches) === 1
            ? sprintf('"%s" does nothing here. The settings of a page only work at the start of the file, before any text.', $matches[1])
            : null;
    }

    /**
     * "![Screen](@media/)" and "[Text]()", left to be finished later.
     */
    private function withoutAddress(Image|Link $node): ?string {
        $text = StringContainerHelper::getChildText($node);

        return match (true) {
            $node instanceof Image && preg_match('~^(?:@(?:media)?/*)?$~', trim($node->getUrl())) === 1 => sprintf('the image "%1$s" has no file. Write ![%1$s](@media/name.png).', $text),
            $node instanceof Link && trim($node->getUrl()) === '' => sprintf('the link "%s" leads nowhere. Write its address between "(" and ")".', $text),
            default => null,
        };
    }

    private function fileOfTheComputer(string $url): ?string {
        if (preg_match('~^@images?/+(.*)$~s', $url, $matches) === 1) {
            return sprintf('there is no "@image/". Images and videos are in the folder "%s", and are written as "@media/%s".', $this->paths->mediaFolder(), rawurldecode($matches[1]));
        }

        return preg_match('~^(?:[a-z]:(?:[\\\\/]|%5C)|file:)~i', $url) === 1
            ? sprintf('"%s" is on your computer, where readers cannot open it. Copy it to the folder of the images or of the files.', rawurldecode($url))
            : null;
    }

    /**
     * @param  list<string>  $lines  Of the page.
     */
    private function isEscaped(?Node $node, array $lines): bool {
        while ($node !== null && ! $node instanceof AbstractBlock) {
            $node = $node->parent();
        }

        $start = (int) $node?->getStartLine();

        return $node !== null && $start > 0 && preg_match('/\\\\\[!|\[\\\\!/', implode("\n", array_slice($lines, $start - 1, (int) $node->getEndLine() - $start + 1))) === 1;
    }

    /**
     * "[Template](@file/my template.xlsx)", which Markdown does not read as a link.
     */
    private function brokenAddress(Paragraph $paragraph): ?string {
        $text = '';

        foreach ($paragraph->children() as $child) {
            $text .= match (true) {
                $child instanceof Text => $child->getLiteral(),
                // The start of "https://site/my file" becomes a link by itself.
                $child instanceof Link && $child->getUrl() === StringContainerHelper::getChildText($child) => $child->getUrl(),
                default => "\n",
            };
        }

        // Names of files may have parentheses, as in "Screenshot (12).png".
        $file = '(@(?:media|files?)/[^\n"“”<>]*?\.[a-z0-9]{2,5}|[^()\n"“”<>]+?\.md(?:#[^ ()\n"“”]*)?|(?:https?://|mailto:|tel:)[^()\n"“”<>]*[^()\n"“”<> ])';

        if (preg_match('~\]\(tel:((?=[^)]* |\()(?:[+\d ./-]|\([\d ]*\))+)\)~i', $text, $matches) === 1) {
            return sprintf('the address has spaces, so the link appears as text. Write (tel:%s).', preg_replace('/[^\d+]/', '', $matches[1]));
        }

        return preg_match('~\]\(' . $file . '(?: +["“”](.*?)["“”])?\)~iu', $text, $matches) === 1 && (str_contains($matches[1], ' ') || isset($matches[2]))
            ? sprintf(
                '%s, so the link appears as text. Write (%s%s).',
                match (true) {
                    str_contains($matches[1], ' ') => 'the address has spaces',
                    str_contains($matches[2] ?? '', '"') => 'the caption has straight quotes inside',
                    default => 'the caption is not between straight quotes',
                },
                str_contains($matches[1], ' ') ? '<' . $matches[1] . '>' : $matches[1],
                isset($matches[2]) ? ' "' . str_replace('"', '”', (string) preg_replace('/"([^"]*)"/', '“$1”', $matches[2])) . '"' : '',
            )
            : null;
    }

    /**
     * "| `ps | grep x` | List |": the "|" of the code starts another cell, and what is left at the end disappears.
     *
     * @param  list<string>  $lines  Of the page.
     * @return array<int, string>  By line.
     */
    private function lostCells(Table $table, array $lines): array {
        $header = $table->firstChild()?->firstChild();
        $start = $table->getStartLine();

        if ($header === null || $start === null) {
            return [];
        }

        $columns = count(iterator_to_array($header->children()));
        $problems = [];

        $body = $table->firstChild()->next();
        $rows = $body === null ? 0 : count(iterator_to_array($body->children()));

        // After the header and the line with the dashes. The end of the table may be the line that closes the block around it.
        foreach (array_slice($lines, $start + 1, $rows, preserve_keys: true) as $index => $line) {
            if (! str_contains($line, '|') && $columns > 1) {
                $problems[$index + 1] = sprintf('"%s" is part of the table. Leave a blank line before it.', mb_strimwidth(trim($line), 0, 40, '…'));

                continue;
            }

            $cells = preg_split('/(?<!\\\\)\|/', (string) preg_replace('/^[\s>]*\|?|\|?\s*$/', '', str_replace("\u{A0}", ' ', $line))) ?: [];

            if (trim(implode('', array_slice($cells, $columns))) !== '') {
                $problems[$index + 1] = 'the row has more cells than the header, so its end does not appear. To write "|" inside a cell, even in code, use "\|".';
            }
        }

        return $problems;
    }

    private function line(Node $node): int {
        $row = null;

        while (! $node instanceof AbstractBlock || $node->getStartLine() === null) {
            $row = $node instanceof TableRow ? $node : $row;
            $node = $node->parent();

            if ($node === null) {
                return 1;
            }
        }

        // Only the table knows its line. The one with the dashes is between the header and the others.
        for ($offset = $row?->parent()?->previous() === null ? 0 : 2; $row?->previous() !== null; $row = $row->previous()) {
            $offset++;
        }

        return $node->getStartLine() + $offset;
    }

    /**
     * "[!BUTON] [Text](page.md)", or "[!BUTTON](page.md)". The ones that exist are not in the text anymore.
     */
    private function unknownMarker(Link $link): ?string {
        $before = $link->previous();
        $text = $link->firstChild();

        if ($text instanceof Text && preg_match('/^!v[ií]deo\b/iu', $text->getLiteral()) === 1) {
            return $this->videoBlock($link->getUrl());
        }

        // "[!FILE](https://…)".
        if ($text instanceof Text && preg_match('/^!([a-z]+)\s*$/i', $text->getLiteral(), $matches) === 1 && isset(ManualBlock::OPTIONS[strtolower($matches[1])])) {
            $name = strtolower($matches[1]);
            $option = ['file' => ' url="%s"', 'include' => ' file="%s"'][$name] ?? '';

            return sprintf('"%s" is the text of the link. Write [!%s%s], alone in its line.', trim($text->getLiteral()), strtoupper($name), sprintf($option, $link->getUrl()));
        }

        if ($text instanceof Text && preg_match('/^!(' . implode('|', ManualSyntax::MARKERS) . ')\b/i', $text->getLiteral(), $matches) === 1) {
            return sprintf('"%s" is the text of the link. Write [!%s] [%s](…).', $text->getLiteral(), strtoupper($matches[1]), trim(substr($text->getLiteral(), strlen($matches[0]))) ?: 'Text');
        }

        if (! $before instanceof Text || ! preg_match('/\[!(\p{L}[\p{L}\w-]*)[^\[\]]*\]\s*$/u', $before->getLiteral(), $matches)) {
            return null;
        }

        $translated = self::TRANSLATED[strtolower(Str::ascii($matches[1]))] ?? null;

        // The name of a block, which has its own message.
        if ($translated !== null && ! in_array($translated, ManualSyntax::MARKERS, strict: true) && ($before->previous() === null || $before->previous() instanceof Newline)) {
            return null;
        }

        $closest = in_array($translated, ManualSyntax::MARKERS, strict: true) ? $translated : Suggestion::closest($matches[1], ManualSyntax::MARKERS);

        return sprintf('%s appears as text', trim($matches[0])) . ($closest === null || in_array(strtolower($matches[1]), ManualSyntax::MARKERS, strict: true)
            ? '. Before a link, use [!BUTTON], [!BUTTON outline] or [!ICON name].'
            : Suggestion::sentence('[!' . strtoupper($closest) . ']'));
    }

    private function unknownIcon(Link $link): ?string {
        $icon = $link->data->get('attributes/data-manual-icon', null);
        $style = $link->data->get('attributes/data-manual-button', '');

        return match (true) {
            $icon === '' => '[!ICON] needs a name, such as [!ICON github]. The names are in https://lucide.dev/icons.',
            is_string($icon) && ! ManualIcon::exists($icon) => sprintf('there is no icon named "%s"', $icon) . (Suggestion::sentence(Suggestion::closest($icon, ManualIcon::names())) ?: '. The names are in https://lucide.dev/icons.'),
            is_string($style) && ! in_array($style, ['', 'outline'], strict: true) => sprintf('"%s" does not exist in [!BUTTON]. Use [!BUTTON] or [!BUTTON outline].', $style),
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
        if (! preg_match('/^\s*\[!(\p{L}[\p{L}\w-]*)/u', $line, $matches)) {
            return null;
        }

        $name = strtolower($matches[1]);

        $translated = self::TRANSLATED[strtolower(Str::ascii($name))] ?? null;

        // The name of a block has no accents, so "[!ATENÇÃO]" is not even read as one. A marker has its own message.
        if (preg_match('/[^\x00-\x7F]/', $name) === 1 || ($translated !== null && $this->blocks->view($name) === null)) {
            return in_array($translated, ManualSyntax::MARKERS, strict: true) ? null : $this->unknownBlock(mb_strtoupper($matches[1]));
        }

        // "> [!NOTE]", as in GitHub.
        if ($paragraph->parent() instanceof BlockQuote && in_array($name, ManualBlock::CALLOUTS, strict: true) && preg_match('/^\s*\[!\w+\]\s*$/', $line)) {
            return null;
        }

        // "> [!info] Title", as in Obsidian.
        if ($paragraph->parent() instanceof BlockQuote) {
            $known = in_array($name, ManualBlock::CALLOUTS, strict: true) ? $name : (in_array($name, ['info', 'faq', 'summary', 'help', 'hint', 'abstract', 'example', 'quote', 'question', 'success', 'todo', 'danger', 'bug', 'failure'], strict: true) ? 'note' : null);

            if ($known !== null) {
                return sprintf('[!%1$s] appears as text. Write [!%2$s title="Title"] … [/%2$s], without the ">".', strtoupper($name), strtoupper($known));
            }
        }

        if ($name === 'video' && $this->blocks->view($name) === null) {
            return $this->videoBlock(preg_match('~(?:@|https?://|/)[^\s"\'\]]+~', $line, $address) === 1 ? $address[0] : '');
        }

        if (! isset(ManualBlock::OPTIONS[$name]) && $this->blocks->view($name) === null) {
            return null;
        }

        // title="Is "free" free?", title="\"Free\"" or title='Free'.
        return preg_match('/=(?:\'|"[^"]*"[^\s\]])/', $line) === 1
            ? sprintf('[!%s] appears as text. A value goes between straight double quotes, and cannot have others inside. In the text, use “these”.', strtoupper($name))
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
        $source = $block->options['from'] ?? '';

        foreach ($block->name === 'cards' ? ['limit' => 'recent', 'only' => 'sections', 'except' => 'sections'] : [] as $option => $needed) {
            if (isset($block->options[$option]) && $source !== $needed) {
                $problems[] = sprintf('"%s" in [!CARDS] only works with from=%s.', $option, $needed);
            }
        }

        foreach (array_intersect_key($block->options, ManualBlock::VALUES, array_flip(ManualBlock::OPTIONS[$block->name])) as $option => $value) {
            if (! in_array($value, explode('|', ManualBlock::VALUES[$option]), strict: true)) {
                $problems[] = sprintf('%s="%s" does not exist in [!%s]. Use %s.', $option, $value, strtoupper($block->name), str_replace('|', ', ', ManualBlock::VALUES[$option]));
            }
        }

        if ($block->name === 'cards' && ! ctype_digit($block->options['limit'] ?? '1')) {
            $problems[] = sprintf('limit="%s" in [!CARDS] must be a number.', $block->options['limit']);
        }

        if ($block->name !== 'cards' || $source !== 'sections') {
            return $problems;
        }

        // Also the ones that this reader cannot open.
        $sections = $this->cards->sectionNames($manifest->without([]));
        // And the ones not translated yet, or with nothing but drafts.
        $known = [...array_merge(...$sections), ...$this->folderNames()];

        foreach (['only', 'except'] as $option) {
            foreach (array_filter(array_map(trim(...), explode(',', $block->options[$option] ?? ''))) as $name) {
                if (! in_array($name, $known, strict: true)) {
                    $problems[] = sprintf('there is no section named "%s", in the "%s" of [!CARDS]', $name, $option)
                        . (Suggestion::sentence(Suggestion::closest($name, array_column($sections, 0))) ?: ($sections === [] ? '.' : sprintf('. Use %s.', implode(', ', array_column($sections, 0)))));
                }
            }
        }

        return $problems;
    }

    /**
     * @return list<string>  Folders of the first level, in every language.
     */
    private function folderNames(): array {
        $names = [];

        foreach (ManualLanguages::all() ?: [null] as $language) {
            foreach (glob(addcslashes($this->paths->languagePath($language), '[]{}*?') . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
                array_push($names, basename($folder), NumberedName::without(basename($folder)));
            }
        }

        return $names;
    }

    private function unknownBlock(string $name): string {
        if (strtolower(Str::ascii($name)) === 'video') {
            return $this->videoBlock();
        }

        $plain = strtolower(Str::ascii($name));
        $meant = self::TRANSLATED[$plain] ?? Suggestion::closest($plain, array_keys(ManualBlock::OPTIONS));

        return sprintf('there is no block named [!%s]', $name) . (Suggestion::sentence($meant === null ? null : '[!' . strtoupper($meant) . ']') ?: '.');
    }

    private function problem(ManualBlock $block): ?string {
        $name = strtoupper($block->name);
        $source = $block->options['from'] ?? null;

        return match (true) {
            $block->name === 'include' => 'a file that is included cannot include another one.',
            $this->blocks->view($block->name) === null && in_array($block->name, ManualSyntax::MARKERS, strict: true) => sprintf('[!%s] goes before a link, in the same line: [!%s] [Text](page.md).', $name, $name === 'ICON' ? 'ICON github' : $name),
            $this->blocks->view($block->name) === null && $block->name === 'video' => $this->videoBlock($block->options['url'] ?? '', $block->options['title'] ?? ''),
            $this->blocks->view($block->name) === null => $this->unknownBlock($name),
            ! $block->closed && $block->needsContent() => sprintf('[!%s] was opened and never closed. Add [/%s] after its content.', $name, $name),
            $block->name === 'cards' && $source !== null && ! in_array($source, self::SOURCES, strict: true) => sprintf(
                '"from=%s" does not exist in [!CARDS]. Use %s.',
                $source,
                implode(', ', self::SOURCES),
            ),
            $block->name === 'cards' && $source !== null && $block->closed && $this->visibleChildren($block) !== [] => sprintf('what is between [!CARDS] and [/CARDS] does not appear, because from=%s creates the cards.', $source),
            $block->name === 'cards' && $source === null && ! $this->blocks->isCustom('cards') => $this->cardsProblem($block),
            $block->name === 'file' && FileCard::from($block->options['url'] ?? '') === null => '[!FILE] needs the "url" of a file, such as "@file/guide.pdf".',
            $block->name === 'tabs' => $this->tabsProblem($block),
            $block->name === 'tab' => match (true) {
                ($block->options['title'] ?? '') === '' => '[!TAB] needs a name, such as [!TAB title="Windows"].',
                ! ($block->parent() instanceof ManualBlock && $block->parent()->name === 'tabs') => '[!TAB] only works between [!TABS] and [/TABS].',
                default => null,
            },
            default => null,
        };
    }

    public static function isMedia(string $url): bool {
        return in_array(strtolower(pathinfo(preg_replace('/[?#].*$/s', '', $url) ?? '', PATHINFO_EXTENSION)), MediaLocator::EXTENSIONS, strict: true);
    }

    /**
     * One that should be in the folder of the images has another warning, as a missing one.
     */
    private function notAnImage(Image $node): ?string {
        $url = trim($node->getUrl());

        // Any other type in the folder of the files. In another site, only it knows what "a.php" is.
        return (preg_match('~' . self::NOT_AN_IMAGE . '~i', $url) === 1 || (preg_match('~^@files?/~', $url) === 1 && ! self::isMedia($url))) && FileCard::from($url) !== null
            ? sprintf('"%s" is not an image or a video, so it does not appear. Write [!FILE url="%s" title="…"].', $url, $url)
            : null;
    }

    private function videoProblem(Image $node): ?string {
        $url = trim($node->getUrl());
        $title = StringContainerHelper::getChildText($node);
        $parent = $node->parent();
        $card = $this->cardOf($node);

        return match (true) {
            ! Video::isFile($url) && Video::from($url) === null => preg_match('~^https?://(?:[\w-]+\.)*(?:youtube(?:-nocookie)?\.com|youtu\.be|vimeo\.com)(?:[/?#]|$)~i', $url) === 1
                ? sprintf('"%s" is not the address of a video. Copy the one of the page that plays it.', $url)
                : null,
            $card !== null && $this->hasLink($card) => sprintf('the video "%s" does not appear, because a card has a link and shows only images. Put it outside [!CARDS].', $title ?: $url),
            trim($title) === '' => sprintf('the video has no description, for those who cannot see it. Write ![What it shows](%s).', $url),
            // It is the link of the card.
            $card !== null => null,
            $parent instanceof Link => sprintf('the video "%s" appears as a link. Remove the link around it to show the player.', $title),
            ! ($parent instanceof Paragraph || $parent instanceof TableCell) || $node->previous() !== null || $node->next() !== null => sprintf('the video "%s" appears as a link, because it is not alone. Leave a blank line before and after it.', $title),
            default => null,
        };
    }

    /**
     * The item of [!CARDS] that has it.
     */
    private function cardOf(Node $node): ?Node {
        $item = $node->parent();

        while ($item !== null && ! $item instanceof ListItem) {
            $item = $item->parent();
        }

        for ($block = $item; $block !== null; $block = $block->parent()) {
            if ($block instanceof ManualBlock && $block->name === 'cards') {
                return $item;
            }
        }

        return null;
    }

    /**
     * Written like the other blocks.
     */
    private function videoBlock(string $url = '', string $title = ''): string {
        return sprintf('there is no block named [!VIDEO]. A video is written like an image: ![%s](%s).', $title ?: 'What it shows', $url ?: '@media/tour.mp4');
    }

    /**
     * What is not an item with a link does not appear.
     */
    private function cardsProblem(ManualBlock $block): ?string {
        if (! $block->hasChildren()) {
            return '[!CARDS] is empty. Write an item for each card, such as "- [Title](page.md) Description", or use from=sections.';
        }

        foreach ($this->visibleChildren($block) as $child) {
            foreach ($child instanceof ListBlock ? $this->items($child) : [$child] as $item) {
                if (! $child instanceof ListBlock || ! ($this->hasLink($item) || $this->hasVideoWithText($item))) {
                    $text = implode(' ', array_map(StringContainerHelper::getChildText(...), $item instanceof ListItem ? $this->withoutLists($item) : [$item]));

                    return sprintf('"%s" does not appear, because each card of [!CARDS] is an item with a link: "- [Title](page.md) Description".', Str::limit(trim($text), 40));
                }
            }
        }

        return null;
    }

    /**
     * @return list<Node>  Without what the author hid in a comment.
     */
    private function visibleChildren(ManualBlock $block): array {
        return array_values(array_filter(
            [...$block->children()],
            fn(Node $child): bool => ! $child instanceof HtmlBlock || ! str_starts_with(ltrim($child->getLiteral()), '<!--'),
        ));
    }

    /**
     * With the ones of the lists inside, which are cards too.
     *
     * @return list<Node>
     */
    private function items(ListBlock $list): array {
        $items = [];

        foreach ($list->children() as $item) {
            $items[] = $item;

            foreach ($item->children() as $child) {
                array_push($items, ...($child instanceof ListBlock ? $this->items($child) : []));
            }
        }

        return $items;
    }

    /**
     * @return list<Node>
     */
    private function withoutLists(Node $item): array {
        return array_values(array_filter([...$item->children()], fn(Node $child): bool => ! $child instanceof ListBlock));
    }

    /**
     * @return iterable<Node>
     */
    private function contentOf(Node $item): iterable {
        foreach ($this->withoutLists($item) as $child) {
            yield from $child->iterator();
        }
    }

    /**
     * Beside a text, a video is a link to it.
     */
    private function hasVideoWithText(Node $item): bool {
        foreach ($this->contentOf($item) as $child) {
            if ($child instanceof Image && Video::from($child->getUrl()) !== null && ($child->previous() ?? $child->next()) !== null) {
                return true;
            }
        }

        return false;
    }

    private function hasLink(Node $item): bool {
        foreach ($this->contentOf($item) as $child) {
            if ($child instanceof Link || $child instanceof HtmlInline) {
                return true;
            }
        }

        return false;
    }

    private function tabsProblem(ManualBlock $block): ?string {
        $names = [];

        foreach ($this->visibleChildren($block) as $child) {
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
