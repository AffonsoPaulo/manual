<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Data\ManualManifest;
use ServeraCloud\Manual\Support\ManualUrl;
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
        private readonly FileLocator $files,
        private readonly ManualPathResolver $paths,
        private readonly PortableUrls $portableUrls,
        private readonly ConfigRepository $config,
    ) {
    }

    /**
     * @return list<string>
     */
    public function warnings(DocumentDescriptor $document, ManualManifest $manifest): array {
        return [
            ...$this->fields->warnings($document, $manifest),
            ...$this->blocks->warnings($document, $manifest),
            ...$this->links($document, $manifest),
            ...$this->images($document),
            ...$this->files($document),
        ];
    }

    /**
     * @return list<string>
     */
    private function links(DocumentDescriptor $document, ManualManifest $manifest): array {
        $warnings = array_map(
            fn(DocumentDescriptor $draft): string => sprintf('link to a draft, which takes this page down after publishing: %s', $draft->relativePath),
            $document->draft ? [] : $this->draftsInHelpers($document, $manifest),
        );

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

    /**
     * The helpers "doc()" and "doc_public()" are already an address here. Without the draft, they are an error.
     *
     * @return list<DocumentDescriptor>
     */
    private function draftsInHelpers(DocumentDescriptor $document, ManualManifest $manifest): array {
        $urls = $this->portableUrls->generator();

        return array_values(array_filter(
            [...$manifest->documents, ...$manifest->others->documents ?? []],
            fn(DocumentDescriptor $page): bool => $page->draft
                && preg_match('~' . preg_quote(ManualUrl::document($page->routePath, $urls), '~') . '(?![\w/%.-])~', $document->markdown) === 1,
        ));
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

    /**
     * @return list<string>
     */
    private function files(DocumentDescriptor $document): array {
        if (! $this->files->enabled()) {
            return [];
        }

        $folder = $this->paths->filesFolder() . '/';
        $names = array_map(fn(string $path): string => '@file/' . substr($path, strlen($folder)), $this->files->all());

        return array_map(
            fn(string $written): string => 'missing file: ' . $written . Suggestion::sentence(Suggestion::closestFile($written, $names)),
            $this->renderer->missingFiles($document),
        );
    }
}
