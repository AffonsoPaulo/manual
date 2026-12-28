<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Content;

use AffonsoPaulo\Manual\Exceptions\InvalidIncludeException;
use AffonsoPaulo\Manual\Markdown\ManualBlock;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownEngine;
use Closure;

/**
 * Puts the text of a file of the "_includes" folder where a page has "[!INCLUDE file="notice.md"]", before anything else
 * is read. So the headings, the blocks and the links of that text work as if they were written in the page.
 */
final class IncludeResolver {
    public const string FOLDER = '_includes';

    public function __construct(private readonly MarkdownEngine $markdown) {
    }

    /**
     * @param  Closure(string, int): string  $read  Gives the text of a file, from its path inside the folder and the size of what goes before each line.
     * @return array{string, list<array{line: int, lines: int, file: string}>}  The text, and where each file is in it.
     */
    public function resolve(string $markdown, string $documentPath, Closure $read): array {
        if (stripos($markdown, '[!include') === false) {
            return [$markdown, []];
        }

        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown));
        $files = [];

        foreach ($this->markdown->parse($markdown)->iterator() as $node) {
            if ($node instanceof ManualBlock && $node->name === 'include') {
                $files[(int) $node->getStartLine()] = $this->path($node->options['file'] ?? '', $documentPath);
            }
        }

        $output = [];
        $places = [];

        foreach ($lines as $index => $line) {
            $file = $files[$index + 1] ?? null;

            if ($file === null) {
                $output[] = $line;

                continue;
            }

            $before = (string) strstr($line, '[', before_needle: true);
            $text = $this->indented(trim($read($file, strlen($before)), "\n"), $before);
            $places[] = ['line' => count($output) + 1, 'lines' => count($text), 'file' => self::FOLDER . '/' . $file];
            array_push($output, ...$text);
        }

        return [implode("\n", $output), $places];
    }

    private function path(string $written, string $documentPath): string {
        $path = str_replace('\\', '/', trim($written));
        $isInside = array_intersect(['', '.', '..'], explode('/', $path)) === [] && ! str_contains($path, ':') && ! str_contains($path, "\0");

        if (! $isInside) {
            throw new InvalidIncludeException(sprintf(
                'An [!INCLUDE] in "%s" needs the name of a file of the "%s" folder, such as [!INCLUDE file="notice.md"].',
                $documentPath,
                self::FOLDER,
            ));
        }

        return preg_match('/\.md$/i', $path) ? $path : $path . '.md';
    }

    /**
     * With blank lines around it, and inside the same quote or item of a list.
     *
     * @param  string  $before  What the line has in front of the block, such as "> " or "- ".
     * @return list<string>
     */
    private function indented(string $text, string $before): array {
        $next = (string) preg_replace('/[^>\s]/', ' ', $before);
        $blank = rtrim($next);
        $lines = array_map(fn(string $line): string => $line === '' ? $blank : $next . $line, explode("\n", $text));

        if ($next !== $before) {
            $lines[0] = $before . substr($lines[0], strlen($next)); // The mark of the item stays in its first line.
        } else {
            array_unshift($lines, $blank);
        }

        return [...$lines, $blank];
    }
}
