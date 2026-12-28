<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\ManualManifest;
use ServeraCloud\Manual\Support\Suggestion;

/**
 * Everything in a page that will not appear as the author expects. "manual:build" shows it for the whole manual, and
 * the page itself while app.debug is on.
 */
final class PageChecker {
    public function __construct(
        private readonly MarkdownRenderer $renderer,
        private readonly PageFieldChecker $fields,
        private readonly BlockChecker $blocks,
        private readonly ImageLocator $images,
        private readonly ManualPathResolver $paths,
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document, ManualManifest $manifest): array {
        return [
            ...$this->fields->warnings($document, $manifest),
            ...$this->blocks->warnings($document),
            ...$this->links($document, $manifest),
            ...$this->images($document),
        ];
    }

    /**
     * @return list<string>
     */
    private function links(DocumentDescriptor $document, ManualManifest $manifest): array {
        $warnings = [];

        foreach ($this->renderer->brokenLinks($document, $manifest) as ['written' => $written, 'target' => $target]) {
            if ($target?->draft === true && ! $document->draft) {
                $warnings[] = sprintf('link to a draft, which will not work after publishing: %s', $written);

                continue;
            }

            $suggestion = $target === null
                ? $this->page($written, $document, $manifest)
                : $this->section($written, $target);
            $warnings[] = 'broken link: ' . $written . Suggestion::sentence($suggestion);
        }

        return $warnings;
    }

    private function section(string $written, DocumentDescriptor $target): ?string {
        [$path, $anchor] = explode('#', $written, 2);
        $closest = Suggestion::closest($anchor, array_column($target->headings, 'anchor'));

        return $closest === null ? null : $path . '#' . $closest;
    }

    private function page(string $written, DocumentDescriptor $document, ManualManifest $manifest): ?string {
        $isFromRoot = str_starts_with($written, '/');
        $folder = $isFromRoot ? '' : $document->sourceDirectoryPath();
        $pages = array_map(
            fn(DocumentDescriptor $page): string => ManualManifest::looseName($page->relativePath),
            [...$manifest->documents, ...$manifest->others->documents ?? []],
        );
        $closest = Suggestion::closestFile(ManualPathResolver::normalizeRoutePath($folder . '/' . $written), $pages);

        return $closest === null ? null : ($isFromRoot ? '/' : '') . $this->pathFrom(ManualManifest::looseName($folder), $closest);
    }

    /**
     * As it would be written in a page of this folder.
     */
    private function pathFrom(string $folder, string $path): string {
        $from = $folder === '' ? [] : explode('/', $folder);
        $to = explode('/', $path);

        while ($from !== [] && count($to) > 1 && $from[0] === $to[0]) {
            array_shift($from);
            array_shift($to);
        }

        return str_repeat('../', count($from)) . implode('/', $to);
    }

    /**
     * @return list<string>
     */
    private function images(DocumentDescriptor $document): array {
        if (! (bool) $this->config->get('manual.images.enabled', true)) {
            return [];
        }

        $folder = $this->paths->imagesFolder() . '/';
        $names = array_map(fn(string $path): string => '@image/' . substr($path, strlen($folder)), $this->images->all());

        return array_map(
            fn(string $written): string => 'missing image: ' . $written . Suggestion::sentence(Suggestion::closestFile($written, $names)),
            $this->renderer->missingImages($document),
        );
    }
}
