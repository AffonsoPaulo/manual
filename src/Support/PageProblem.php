<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Support;

use Illuminate\Support\HtmlString;
use ServeraCloud\Manual\Data\DocumentDescriptor;

/**
 * A warning in parts, for the list at the top of the page: what is wrong, how to fix it, and where it is.
 */
final readonly class PageProblem {
    private function __construct(public HtmlString $text, public ?HtmlString $solution, public string $place, public ?string $url, private int $line) {
    }

    /**
     * @param  list<string>  $warnings  As "manual:build" shows them.
     * @return list<self>  In the order of the file. The ones without a line, which are of the settings, come first.
     */
    public static function all(array $warnings, ?DocumentDescriptor $document): array {
        $problems = array_map(fn(string $warning): self => self::from($warning, $document), $warnings);
        usort($problems, fn(self $left, self $right): int => $left->line <=> $right->line);

        return $problems;
    }

    public static function from(string $warning, ?DocumentDescriptor $document): self {
        $file = $document->relativePath ?? '';
        $place = '';

        // "line 9: …", "_includes/notice.md: …" and "broken link in line 9: …".
        if (preg_match('/^((?:broken link|missing image|missing video|missing file)(?= in )|)(?: in )?(line \d+|[^":]+\.md): (.*)$/s', $warning, $matches) === 1) {
            $place = $matches[2];
            $warning = ($matches[1] === '' ? '' : $matches[1] . ': ') . $matches[3];
        }

        $line = str_starts_with($place, 'line ') ? (int) substr($place, 5) : 0;
        // An address has no quotes, and may have a sentence in it, as in "1. Intro.md".
        $next = preg_match('/^(?:broken link|missing|link to a draft|"files\.enabled")/', $warning) === 1
            ? '(?:Did you mean "|The name of a page |The file exists, |Put it in the folder ")'
            : '\p{Lu}';
        // The first sentence that ends outside quotes says what is wrong.
        [$text, $solution] = preg_match('/^((?:[^"]|"[^"]*")+?)\. (?=' . $next . ')(.+)$/su', $warning, $matches) === 1
            ? [$matches[1], $matches[2]]
            : [rtrim($warning, '.'), null];

        return new self(
            self::html(ucfirst($text)),
            $solution === null ? null : self::html($solution),
            match (true) {
                $line > 0 => $file . ':' . $line,
                $place !== '' => $place,
                default => $file,
            },
            EditorLink::to($line > 0 || $place === '' ? $file : $place, $line, $document),
            $line,
        );
    }

    /**
     * What is between quotes, a block, a link or an address appears as code.
     */
    private static function html(string $text): HtmlString {
        $parts = preg_split('~("[^"]+"|!?\[[^\]\n]+\](?:\([^)\n]*\))?|(?<=: )\S.*$)~u', $text, flags: PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        return new HtmlString(implode('', array_map(
            fn(string $part, int $index): string => $index % 2 === 0
                ? e($part)
                : '<code>' . e(preg_replace('/^"(.+)"$/s', '$1', $part)) . '</code>',
            $parts,
            array_keys($parts),
        )));
    }
}
