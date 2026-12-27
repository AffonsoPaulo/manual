<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

final readonly class RenderedManualPage {
    /**
     * @param  list<array<string, mixed>>  $navigation
     * @param  list<BreadcrumbItem>  $breadcrumbs
     * @param  array<string, string>|null  $previous
     * @param  array<string, string>|null  $next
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
    ) {
    }

    /**
     * The content without a leading H1 equal to the page title, which the layout already shows.
     */
    public function articleHtml(): string {
        if (! preg_match('~\A\s*<h1\b[^>]*>(.*?)</h1>\s*~s', $this->html, $matches)) {
            return $this->html;
        }

        $heading = html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $heading = trim((string) preg_replace('/\s+/u', ' ', $heading));

        return $heading === $this->document->title
            ? substr($this->html, strlen($matches[0]))
            : $this->html;
    }
}
