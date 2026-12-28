<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

final readonly class RenderedManualPage {
    /**
     * @param  list<array<string, mixed>>  $navigation
     * @param  list<BreadcrumbItem>  $breadcrumbs
     * @param  array<string, string>|null  $previous
     * @param  array<string, string>|null  $next
     * @param  list<array{title: string, description: string|null, url: string, icon: string|null, image: array{light: string, dark: string|null}|null, color: array{string, string}|null}>  $children  Pages of the section, for index documents.
     * @param  list<DocumentError>  $problems  Invalid documents, only while app.debug is on.
     */
    public function __construct(
        public DocumentDescriptor $document,
        public string $html,
        public array $navigation,
        public array $breadcrumbs,
        public ?array $previous,
        public ?array $next,
        public string $siteTitle,
        public ?string $searchEndpoint,
        public array $children = [],
        public ?string $editUrl = null,
        public array $problems = [],
        /** @var list<string> What will not appear as expected in this page, only while app.debug is on. */
        public array $warnings = [],
        /** Changes with the page, only while app.debug is on. */
        public string $version = '',
        /** @var list<string> Buttons of the page: "markdown", "link" and "edit". */
        public array $actions = [],
        /** Class with the color of the section. */
        public string $sectionColor = '',
        /** CSS with the colors of every section. */
        public string $sectionColors = '',
        /** @var list<string>|false Middleware of the page and of its sections, or false when it could not be read. Whoever shows the page must run it. */
        public array|false $middleware = [],
    ) {
    }

    /**
     * Headings listed in the table of contents, or none when the page is too short to need one.
     *
     * @return list<Heading>
     */
    public function tableOfContents(): array {
        $headings = array_values(array_filter(
            $this->document->headings,
            fn(Heading $heading): bool => $heading->level >= 2 && $heading->level <= 4,
        ));

        return count($headings) < 2 ? [] : $headings;
    }

    /**
     * The content without a leading H1 equal to the page title, which the layout already shows. It may be inside a header.
     */
    public function articleHtml(): string {
        $first = $this->document->headings[0] ?? null;

        if ($first === null || $first->level !== 1 || $first->text !== $this->document->title) {
            return $this->html;
        }

        $pattern = '~\A(\s*(?:<div class="manual-(?:block manual-hero|hero-text)\b[^>]*>\s*)*)<h1\b[^>]*\bid="' . preg_quote(e($first->anchor), '~') . '"[^>]*>.*?</h1>\s*~s';

        return (string) preg_replace($pattern, '$1', $this->html, 1);
    }

    /**
     * The source of the page, with its title, to be copied. Comments are notes of the author and stay out, unless the
     * page shows them, as in a code example. The finished page is what tells one from the other, not a second reading
     * of the Markdown that could disagree with it.
     */
    public function markdown(): string {
        $words = fn(string $text): string => (string) preg_replace('/[^\p{L}\p{N}]+/u', '', $text);
        $shown = $words(html_entity_decode(strip_tags($this->html), ENT_QUOTES | ENT_HTML5));
        $markdown = $this->document->markdown;
        $codes = preg_match_all('~>([^<>]*)</code>~', $this->html, $matches) ? array_fill_keys($matches[1], true) : [];
        $source = '';
        $at = 0;

        while (preg_match('~<!--.*?(?:-->|\z)~s', $markdown, $matches, PREG_OFFSET_CAPTURE, $at)) { // One that never ends may hide everything after it.
            [$comment, $start] = $matches[0];
            $source .= substr($markdown, $at, $start - $at);
            $code = $this->inlineCodeAround($markdown, $at, $start, $codes);
            $at = $start + strlen($code ?? $comment);
            $source .= $code ?? (str_contains($shown, $words($comment)) ? $comment : '');
        }

        $source = trim($source . substr($markdown, $at));

        return (str_starts_with($source, '# ') || $this->titleAnchor() !== null ? '' : '# ' . $this->document->title . "\n\n") . $source . "\n";
    }

    /**
     * The rest of a code such as `<!--`, which starts no comment. Only when the page shows that same code.
     *
     * @param  int  $from  Where the text not yet copied starts.
     * @param  array<array-key, true>  $codes  What the page shows as code.
     */
    private function inlineCodeAround(string $markdown, int $from, int $start, array $codes): ?string {
        if (! preg_match('/(?<![`\\\\])(`+)([^`\r\n]*)$/D', substr($markdown, $from, $start - $from), $opening)
            || ! preg_match('/\G([^`\r\n]*)' . $opening[1] . '(?!`)/', $markdown, $closing, 0, $start)
            || ! isset($codes[htmlspecialchars(trim($opening[2] . $closing[1]), ENT_NOQUOTES)])) {
            return null;
        }

        return $closing[1];
    }

    /**
     * Anchor of the H1 left out of the content, so that links to it lead to the title in the layout.
     */
    public function titleAnchor(): ?string {
        return $this->articleHtml() === $this->html ? null : $this->document->headings[0]->anchor;
    }
}
