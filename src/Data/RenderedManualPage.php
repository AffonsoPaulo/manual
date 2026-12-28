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
        /** @var list<string> Buttons of the page: "markdown", "link" and "edit". */
        public array $actions = [],
        /** Class with the color of the section. */
        public string $sectionColor = '',
        /** CSS with the colors of every section. */
        public string $sectionColors = '',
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

    /** Comments, and before them the code that must stay as it is: blocks between fences and text between backticks. */
    private const string COMMENTS = <<<'REGEX'
        ~^[ \t>]*(`{3,}|\~{3,})[^\n]*\n(?:.*?^[ \t>]*\1[`\~]*[ \t]*$|.*\z)(*SKIP)(*F)
        |(?<!`)(`+)(?!`)(?:(?!\n[ \t]*\n).)*?(?<!`)\2(?!`)(*SKIP)(*F)
        |<!--.*?(?:-->|\z)~msx
        REGEX;

    /**
     * The source of the page, with its title, to be copied. Comments are notes of the author, and the page does not show them.
     */
    public function markdown(): string {
        $source = trim((string) preg_replace(self::COMMENTS, '', $this->document->markdown));

        return (str_starts_with($source, '# ') ? '' : '# ' . $this->document->title . "\n\n") . $source . "\n";
    }

    /**
     * Anchor of the H1 left out of the content, so that links to it lead to the title in the layout.
     */
    public function titleAnchor(): ?string {
        return $this->articleHtml() === $this->html ? null : $this->document->headings[0]->anchor;
    }
}
