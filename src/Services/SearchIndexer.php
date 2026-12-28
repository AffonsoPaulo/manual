<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services;

use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Content\MarkdownText;
use Closure;

final class SearchIndexer {
    /**
     * @param  Closure(string): string  $urlGenerator
     * @return array{generated_at: string, documents: list<array<string, mixed>>}
     */
    public function build(ManualManifest $manifest, Closure $urlGenerator): array {
        $documents = [];

        foreach ($manifest->visibleDocuments as $document) {
            // What comes before each heading, and so where each part of the text starts.
            $parts = explode(MarkdownText::HEADING_MARK, $document->plainText);
            $start = 0;
            $sections = [];

            foreach ($document->headings as $index => $heading) {
                $start += mb_strlen($parts[$index] ?? '');
                $sections[] = ['title' => $heading->text, 'anchor' => $heading->anchor, 'start' => $start];
            }

            $documents[] = [
                'title' => $document->title,
                'description' => $document->description,
                'sections' => $sections,
                'content' => implode('', $parts),
                'path' => $document->routePath,
                'url' => $urlGenerator($document->routePath),
            ];
        }

        return [
            'generated_at' => now()->toIso8601String(),
            'documents' => $documents,
        ];
    }
}
