<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Closure;
use ServeraCloud\Manual\Data\Heading;
use ServeraCloud\Manual\Data\ManualManifest;

final class SearchIndexer {
    /**
     * @param  Closure(string): string  $urlGenerator
     * @return array{generated_at: string, documents: list<array<string, mixed>>}
     */
    public function build(ManualManifest $manifest, Closure $urlGenerator): array {
        $documents = [];

        foreach ($manifest->visibleDocuments as $document) {
            $documents[] = [
                'title' => $document->title,
                'description' => $document->description,
                'sections' => array_map(
                    fn(Heading $heading): array => ['title' => $heading->text, 'anchor' => $heading->anchor],
                    $document->headings,
                ),
                'content' => $document->plainText,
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
