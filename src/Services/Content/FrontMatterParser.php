<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Content;

use AffonsoPaulo\Manual\Data\ParsedFrontMatter;
use AffonsoPaulo\Manual\Exceptions\InvalidFrontMatterException;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\ManualUrl;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\NodeIterator;
use League\CommonMark\Parser\MarkdownParser;
use Normalizer;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

final class FrontMatterParser {
    private const array TEXT_FIELDS = ['title', 'slug', 'url', 'description', 'key', 'icon', 'image', 'layout'];

    private const array DATE_FIELDS = ['published', 'updated'];

    /** A custom view may read others, so an unknown one is not an error. */
    public const array FIELDS = [...self::TEXT_FIELDS, ...self::DATE_FIELDS, 'color', 'draft', 'hidden', 'middleware', 'order', 'page_actions', 'redirect_from'];

    public const array PAGE_ACTIONS = ['markdown', 'link', 'edit'];

    /** BSR_ANYCRLF: otherwise \R also matches a byte that is part of some letters, such as "Å". */
    private const string SETTINGS = '/(*BSR_ANYCRLF)\A(?:[ \t]*\R)*(?:[ \t]|\xC2\xA0)*---[ \t]*\R(?:(.*?)\R)??---[ \t]*(?:\R|\z)/s';

    public function parse(string $contents, string $documentPath): ParsedFrontMatter {
        if (! preg_match(self::SETTINGS, $contents, $matches)) {
            $this->guardMisplacedMiddleware($contents, $documentPath);

            return new ParsedFrontMatter([], $contents);
        }

        $written = str_replace(["\r\n", "\r"], "\n", $matches[1] ?? '');
        $linesBefore = substr_count((string) strstr($contents, '---', before_needle: true), "\n") + 1;

        try {
            $yaml = $this->protectText($written);
            $attributes = Yaml::parse($yaml);
        } catch (ParseException $exception) {
            if ($exception->getParsedLine() > 0) {
                $exception->setParsedLine($exception->getParsedLine() + $linesBefore);
            }

            throw new InvalidFrontMatterException(sprintf(
                'Invalid YAML front matter in "%s": %s%s',
                $documentPath,
                $exception->getMessage(),
                $this->missingSpace($written, $linesBefore),
            ), previous: $exception);
        }

        if ($attributes === null) {
            $attributes = [];
        }

        // In "title:Invoices: how to", YAML takes "title:Invoices" as the name.
        $isGlued = is_array($attributes) && preg_grep('/^(?:' . implode('|', self::FIELDS) . '):/', array_map(strval(...), array_keys($attributes))) !== [];

        if (! is_array($attributes) || $isGlued || ($attributes !== [] && array_is_list($attributes))) {
            throw new InvalidFrontMatterException(sprintf(
                'The settings at the start of "%s" must be written as "name: value", one in each line.%s',
                $documentPath,
                $this->missingSpace($written, $linesBefore),
            ));
        }

        foreach ($attributes as $name => $value) {
            // Ignoring these would leave open a page that was meant to be restricted.
            if (($this->isMiddleware($name) && ($name !== 'middleware' || $value === null)) || (is_array($value) && $this->hasMiddleware($value))) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "middleware" front matter for "%s" must be written in lower case, have a value and be outside the other fields.',
                    $documentPath,
                ));
            }

            // More tolerant than the suggestions: a false alarm costs less than an open page. Only "middle_name" is a real word.
            if ($name !== 'middleware' && ! str_ends_with(strtolower((string) $name), 'name') && levenshtein(strtolower((string) $name), 'middleware') <= 3) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "%s" front matter for "%s" must be written as "middleware", or the page would be open to anyone.',
                    $name,
                    $documentPath,
                ));
            }
        }

        // A field left blank is the same as a missing one.
        $attributes = array_filter($attributes, fn(mixed $value): bool => $value !== null);
        $normalized = $this->normalizeAttributes($this->restoreNumericText($attributes, $yaml), $documentPath, $yaml);

        if (! array_key_exists('middleware', $normalized)) {
            $this->guardMisplacedMiddleware($contents, $documentPath);
        }

        return new ParsedFrontMatter(
            attributes: $normalized,
            body: substr($contents, strlen($matches[0])),
        );
    }

    /**
     * What the settings of a page with an error say about its address.
     *
     * @return list<array<string, string>>  Each "url" and "slug".
     */
    public function addresses(string $contents): array {
        // Without the closing line, everything may be a setting.
        $yaml = str_replace(["\r\n", "\r"], "\n", preg_match(self::SETTINGS, $contents, $matches) ? $matches[1] ?? '' : $contents);

        $addresses = $this->addressesIn($this->protectText($yaml));

        if ($addresses !== []) {
            return $addresses;
        }

        // Another setting is wrong, so each of these is read alone, with the lines below that belong to it.
        preg_match_all('/^(["\']?)(?:url|slug)\1[ \t]*:.*(?:\n(?:[ \t]+.*|(?=\n)))*/m', $yaml, $settings);
        $addresses = array_merge(...array_map($this->addressesIn(...), $settings[0]));

        preg_match_all('/(?:^|[{,])[ \t]*(["\']?)(url|slug)\1[ \t]*:[ \t]*(["\']?)([^\n]+?)\3[ \t]*(?:[ \t]#.*|[,}].*)?$/m', $yaml, $lines, PREG_SET_ORDER);

        return [...$addresses, ...array_map(fn(array $line): array => [$line[2] => $line[4]], $lines)];
    }

    /**
     * @return list<array<string, string>>
     */
    private function addressesIn(string $yaml): array {
        try {
            $attributes = Yaml::parse($yaml);
        } catch (ParseException) {
            return [];
        }

        $attributes = is_array($attributes) ? $this->restoreNumericText($attributes, $yaml) : [];
        $written = array_filter(array_intersect_key($attributes, ['url' => '', 'slug' => '']), is_string(...));

        return array_map(fn(string $name): array => [$name => $written[$name]], array_keys($written));
    }

    /**
     * In any case and with invisible characters, which come along with copied text.
     */
    private function isMiddleware(int|string $name): bool {
        return strtolower(str_replace(' ', '', $this->visible((string) $name))) === 'middleware';
    }

    private function visible(string $text): string {
        return trim((string) preg_replace('/[\p{Z}\p{C}]+/u', ' ', mb_scrub($text)));
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private function hasMiddleware(array $values): bool {
        foreach ($values as $name => $value) {
            if ($this->isMiddleware($name) || (is_array($value) && $this->hasMiddleware($value))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Settings without the closing line, with text before them or inside another field are not read. That must not
     * happen in silence to the ones that restrict the page. Examples inside code blocks are fine.
     */
    private function guardMisplacedMiddleware(string $contents, string $documentPath): void {
        if (stripos($contents, 'middleware') === false) {
            return;
        }

        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $contents));
        $inSettings = false;
        $code = null;

        foreach ($lines as $index => $line) {
            $line = $this->visible($line);
            $isSetting = preg_match('/^(["\']?)middleware\1\s*:/i', $line) === 1;

            // As a word that starts a sentence: "Middleware: a layer of the application".
            $isText = ! $inSettings && preg_match('/^Middleware: \w+ \w/u', $line) === 1;

            if ($isSetting && ! $isText && ! isset(($code ??= $this->linesOfCode($lines))[$index + 1])) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "middleware" in "%s" is not where it has effect. It must be in the settings at the start of the file, between two "---" lines. In an example, put it inside a code block.',
                    $documentPath,
                ));
            }

            // Between a "---" and the first line that cannot be a setting.
            $inSettings = $line === '---' || ($inSettings && preg_match('/^(?:$|#|-\s|[^\s:]+\s*:)/', $line) === 1);
        }
    }

    /**
     * Lines inside the blocks of code that have an end, as the Markdown parser sees them.
     *
     * @param  list<string>  $lines
     * @return array<int, true>  By the number of the line, from 1.
     */
    private function linesOfCode(array $lines): array {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $code = [];

        foreach ((new MarkdownParser($environment))->parse(implode("\n", [...$lines, 'end']))->iterator(NodeIterator::FLAG_BLOCKS_ONLY) as $node) {
            $start = $node instanceof FencedCode ? $node->getStartLine() : null;
            $end = $node instanceof FencedCode ? $node->getEndLine() : null;

            if ($start === null || $end === null || $end <= $start) {
                continue;
            }

            // Without the closing mark, the rest of the page would count as code, including the line added above.
            $mark = trim($lines[$end - 1] ?? '', " \t>");

            if (strlen($mark) >= $node->getLength() && trim($mark, $node->getChar()) === '') {
                $code += array_fill_keys(range($start, $end), true);
            }
        }

        return $code;
    }

    /**
     * "title:Invoices", which YAML does not read as a setting.
     *
     * @param  int  $linesBefore  Lines of the file before the settings.
     */
    private function missingSpace(string $yaml, int $linesBefore): string {
        if (! preg_match('/^(' . implode('|', self::FIELDS) . '):(?=\S)/m', $yaml, $matches, PREG_OFFSET_CAPTURE)) {
            return '';
        }

        return sprintf(' Add a space after "%s:", at line %d.', $matches[1][0], substr_count($yaml, "\n", 0, $matches[1][1]) + 1 + $linesBefore);
    }

    /**
     * In a title or description, a colon and a "#" are part of the sentence, as is a symbol or a quoted word at the start.
     * YAML takes them as errors, or drops the text after them. The "@media/" of an image is also an error for it.
     *
     * It also reads "color: #0f766e" as a comment, and a list of such colors is an error. The value is kept as text,
     * with its spaces, so manual:build can warn about the missing quotes.
     */
    private function protectText(string $yaml): string {
        // The space of a text copied from Word or from a site may be another character.
        $yaml = preg_replace('/^([ \t]*[\w-]+:)[ \t]*(?:\xC2\xA0)+/m', '$1 ', $yaml) ?? $yaml;
        $yaml = preg_replace_callback(
            '/^((?:title|description)[ \t]*:[ \t]+)(\S[^\n]*)$(?!\n[ \t]+\S)/m',
            function (array $matches): string {
                // Already between quotes, with the end in another line, or a text of several lines after "|" or ">".
                if (preg_match('/^(?:"(?:[^"\\\\]|\\\\.)*+(?:"[ \t]*(?:#.*)?)?|\'(?:[^\']|\'\')*+(?:\'[ \t]*(?:#.*)?)?|[|>][-+\d]*[ \t]*(?:#.*)?)$/', $matches[2]) === 1) {
                    return $matches[0];
                }

                // As text, it would leave open a page that was meant to be restricted. YAML reads it, and it becomes an error.
                if (preg_match('/^[^\p{L}\p{N}].*middlewares?["\'\p{Z}\p{C}]*:/iu', mb_scrub($matches[2])) === 1) {
                    return $matches[0];
                }

                // With a space on both sides, it is a comment.
                $text = rtrim((string) preg_replace('/(?:^|[ \t])#(?:[ \t].*)?$/', '', preg_replace('/((?:^|[ \t])#)[ \t].*$/U', '$1', $matches[2]) ?? ''));

                $written = $text;
                $text = $this->withoutOuterQuotes($text);

                // What YAML reads in another way: a ":", a "#", and a symbol or a quoted word at the start.
                return $text !== $written || preg_match('/:(?:[ \t]|$)|(?:^|[ \t])#\S|^(?:["\'\[\]{}|>&*!%@`,]|[-?:](?:[ \t]|$))/', $text) === 1
                    ? $matches[1] . json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
                    : $matches[0];
            },
            $yaml,
        ) ?? $yaml;

        $yaml = preg_replace('/^((?:image|icon)[ \t]*:[ \t]+)(@[^\n"\\\\]*?)[ \t]*(?:[ \t]#[ \t].*)?$/m', '$1"$2"', $yaml) ?? $yaml;

        return preg_replace_callback(
            '/^(color[ \t]*:)([ \t]+(?:#[\da-f]{3,8}\b|\[(?=[ \t]*#|[^"\'\r\n]*,[ \t]*#))[^\r\n]*)/mi',
            fn(array $matches): string => $matches[1] . ' ' . json_encode($matches[2], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            $yaml,
        ) ?? $yaml;
    }

    /**
     * 'What's new' and "Click "Save" to finish" are between quotes, but 'A' and 'B' is not.
     */
    private function withoutOuterQuotes(string $text): string {
        $quote = $text[0] ?? '';

        if (! in_array($quote, ['"', "'"], strict: true) || strlen($text) < 3 || ! str_ends_with($text, $quote)) {
            return $text;
        }

        // The second one, except for an apostrophe. After a space, it opens another pair inside the first.
        return preg_match('/^.(?:[^' . $quote . ']|(?<=[\p{L}\p{N}])' . $quote . '(?=[\p{L}\p{N}]))*+(?:(?<=[\s(])' . $quote . '|' . $quote . '$)/u', $text) === 1
            ? substr($text, 1, -1)
            : $text;
    }

    /**
     * YAML reads unquoted values such as "2024", "1.10" or "2024-01-01" as numbers. Text
     * fields and dates keep them exactly as written.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function restoreNumericText(array $attributes, string $yaml): array {
        foreach ([...self::TEXT_FIELDS, ...self::DATE_FIELDS] as $key) {
            $value = $attributes[$key] ?? null;

            if (! is_int($value) && ! is_float($value)) {
                continue;
            }

            $attributes[$key] = preg_match('/^(["\']?)' . $key . '\1[ \t]*:[ \t]+(.+?)[ \t]*(?:[ \t]#.*)?$/m', $yaml, $matches)
                ? $matches[2]
                : (string) $value;
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $attributes, string $documentPath, string $yaml): array {
        foreach (self::TEXT_FIELDS as $key) {
            if (array_key_exists($key, $attributes) && ! is_string($attributes[$key])) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "%s" front matter for "%s" must be a string.',
                    $key,
                    $documentPath,
                ));
            }
        }

        foreach (self::DATE_FIELDS as $key) {
            if (array_key_exists($key, $attributes)) {
                $attributes[$key] = $this->date($attributes[$key]) ?? throw new InvalidFrontMatterException(sprintf(
                    'The "%s" front matter for "%s" must be a date written as year-month-day, such as 2026-12-03.%s',
                    $key,
                    $documentPath,
                    match ($attributes[$key]) {
                        false => ' To keep the page from the readers, use "draft: true".',
                        true => ' Every page is published, unless it has "draft: true".',
                        default => '',
                    },
                ));
            }
        }

        $actions = $attributes['page_actions'] ?? [];

        if (! is_array($actions) || array_filter($actions, fn(mixed $action): bool => ! in_array($action, self::PAGE_ACTIONS, strict: true)) !== []) {
            throw new InvalidFrontMatterException(sprintf(
                'The "page_actions" front matter for "%s" must be a list with any of: %s.',
                $documentPath,
                implode(', ', self::PAGE_ACTIONS),
            ));
        }

        if (array_key_exists('middleware', $attributes)) {
            $middleware = is_array($attributes['middleware']) ? array_values($attributes['middleware']) : [$attributes['middleware']];

            foreach ($middleware as $name) {
                if (! is_string($name) || trim($name) === '') {
                    throw new InvalidFrontMatterException(sprintf(
                        'The "middleware" front matter for "%s" must be a name or a list of names, such as [auth, can:read-invoices].',
                        $documentPath,
                    ));
                }
            }

            $attributes['middleware'] = array_map(trim(...), $middleware);
        }

        if (($attributes['layout'] ?? 'home') !== 'home') {
            throw new InvalidFrontMatterException(sprintf(
                'The "layout" front matter for "%s" only accepts "home".',
                $documentPath,
            ));
        }

        foreach (['hidden', 'draft'] as $key) {
            if (array_key_exists($key, $attributes) && ! is_bool($attributes[$key])) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "%s" front matter for "%s" must be true or false.',
                    $key,
                    $documentPath,
                ));
            }
        }

        if (array_key_exists('redirect_from', $attributes)) {
            $addresses = is_array($attributes['redirect_from']) ? array_values($attributes['redirect_from']) : [$attributes['redirect_from']];
            // An address may be a number, such as "2024", unless YAML changed it, as in "2024-01-01" and "1.10".
            $addresses = array_map(fn(mixed $address): string => is_string($address) || (is_int($address) && str_contains($yaml, (string) $address)) ? $this->oldAddress((string) $address) : '', $addresses);

            if (in_array('', $addresses, strict: true)) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "redirect_from" front matter for "%s" must be an old address of the page or a list of them, such as [guides/old-name]. Dates and numbers with a dot need quotes.',
                    $documentPath,
                ));
            }

            $attributes['redirect_from'] = array_map(fn(string $address): string => Normalizer::normalize($address) ?: $address, $addresses);
        }

        if (array_key_exists('order', $attributes)) {
            $order = $attributes['order'];

            if (! is_int($order) && ! (is_string($order) && preg_match('/^-?\d+$/', $order))) {
                throw new InvalidFrontMatterException(sprintf(
                    'The "order" front matter for "%s" must be an integer.',
                    $documentPath,
                ));
            }

            $attributes['order'] = (int) $order;
        }

        if (array_key_exists('key', $attributes)) {
            $docKey = trim((string) $attributes['key']);

            if ($docKey === '') {
                throw new InvalidFrontMatterException(sprintf(
                    'The "key" front matter for "%s" cannot be empty.',
                    $documentPath,
                ));
            }

            $attributes['key'] = $docKey;
        }

        return $attributes;
    }

    /**
     * As it is in the address bar, or as the name of the file: what counts is the part after the address of the manual.
     */
    private function oldAddress(string $written): string {
        $path = ManualUrl::withoutPrefix(preg_replace('~^https?://[^/]*~i', '', trim($written), count: $isFull) ?? '');
        $path = explode('?', explode('#', $path)[0])[0];
        $path = ManualPathResolver::normalizeRoutePath($isFull > 0 || str_contains($path, '%') ? rawurldecode($path) : $path);

        return preg_match('/\.md$/i', $path) ? ManualPathResolver::routePathOf($path) : $path;
    }

    private function date(mixed $value): ?string {
        if (! is_string($value)
            || ! preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim($value), $matches)
            || ! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $matches[1], $matches[2], $matches[3]);
    }
}
