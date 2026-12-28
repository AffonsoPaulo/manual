<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Checks;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownEngine;
use AffonsoPaulo\Manual\Services\Rendering\PageCards;
use AffonsoPaulo\Manual\Services\Rendering\PageReferences;
use AffonsoPaulo\Manual\Support\Html;
use WeakMap;

/**
 * Links, images, videos and files of a page that do not exist, and the files that it uses.
 */
final class ReferenceChecker {
    /** @var WeakMap<DocumentDescriptor, string> Read once, however many links lead to the page. */
    private WeakMap $pageWithAnchors;

    public function __construct(
        private readonly MarkdownEngine $markdown,
        private readonly PageReferences $references,
        private readonly PageCards $cards,
        private readonly MediaLocator $media,
        private readonly FileLocator $files,
    ) {
        $this->pageWithAnchors = new WeakMap();
    }

    /**
     * Links to files or sections that do not exist, and to drafts, as written by the author. The target is the
     * page that does not have the section.
     *
     * @return list<array{written: string, target: DocumentDescriptor|null}>
     */
    public function brokenLinks(DocumentDescriptor $document, ManualManifest $manifest): array {
        $broken = [];

        $dom = Html::document($this->markdown->toHtml($document->markdown));

        foreach ($this->references->pages($dom, $document) as [, $path, $suffix]) {
            $target = $this->references->resolveLinkedDocument($manifest, $document, $path);

            if ($target === null && $this->references->isMissing($path, $document, $manifest)) {
                $broken[$path] = ['written' => $path, 'target' => null];
            } elseif ($target !== null && (($target->draft && ! $document->draft) || ! $this->hasSection($target, $this->references->toExistingSection($target, $suffix)))) {
                $written = $path . rawurldecode($suffix);
                $broken[$written] = ['written' => $written, 'target' => $target];
            }
        }

        foreach ($dom->getElementsByTagName('a') as $link) {
            $reference = $link->getAttribute('href');

            if (str_starts_with($reference, '#') && ! $this->hasSection($document, $this->references->toExistingSection($document, $reference))) {
                $written = rawurldecode($reference);
                $broken[$written] = ['written' => $written, 'target' => $document];
            }
        }

        return array_values($broken);
    }

    /**
     * Images that do not exist in the images folder, the only one served, as written by the author.
     *
     * @return list<string>
     */
    public function missingImages(DocumentDescriptor $document): array {
        $missing = [];
        $dom = Html::document($this->markdown->toHtml($document->markdown));

        foreach ($this->references->images($dom, $document) as [$node, , $written, , $path]) {
            $found = $this->media->find($path) ?? ($node->tagName === 'a' ? $this->media->findSubtitles($path) : null);

            if ($found === null || ! $this->media->hasExactName($path)) {
                $missing[$written] = $written;
            }
        }

        foreach ($dom->getElementsByTagName('img') as $image) {
            [$light, $written] = array_pad(explode('#dark=', $image->getAttribute('src'), 2), 2, null);

            if ($written !== null && $this->references->darkReference($light, $written, $document) === null) {
                $missing['#dark=' . $written] = '#dark=' . rawurldecode($written);
            }
        }

        $card = $this->cards->imagePath($document);

        if ($card !== null && ($this->media->find($card) === null || ! $this->media->hasExactName($card))) {
            $missing[$card] = (string) $document->frontMatter['image'];
        }

        return array_values($missing);
    }

    /**
     * Files offered for download that do not exist, as written by the author.
     *
     * @return list<string>
     */
    public function missingFiles(DocumentDescriptor $document): array {
        $missing = [];

        foreach ($this->references->files(Html::document($this->markdown->toHtml($document->markdown)), $document) as [$written, , $path]) {
            if ($this->files->find($path) === null || ! $this->files->hasExactName($path)) {
                $missing[$written] = $written;
            }
        }

        return array_values($missing);
    }

    /**
     * What the page uses from the folders of the images and of the files.
     *
     * @return array{media: list<string>, files: list<string>}  Relative to the source folder.
     */
    public function usedFiles(DocumentDescriptor $document): array {
        $dom = Html::document($this->markdown->toHtml($document->markdown));
        $media = array_filter([$this->cards->imagePath($document)]);
        $files = [];

        foreach ($this->references->images($dom, $document) as [, , , , $path]) {
            $media[] = $path;
        }

        foreach ($this->references->files($dom, $document) as [, , $path]) {
            $files[] = $path;
        }

        return [
            'media' => array_values(array_filter(array_unique($media), fn(string $path): bool => $this->media->find($path) !== null)),
            'files' => array_values(array_filter(array_unique($files), fn(string $path): bool => $this->files->find($path) !== null)),
        ];
    }

    /**
     * @param  string  $suffix  Query and fragment of a link.
     */
    private function hasSection(DocumentDescriptor $document, string $suffix): bool {
        $anchor = rawurldecode((string) parse_url('x' . $suffix, PHP_URL_FRAGMENT));
        // Browsers read what comes after ":~:" as an instruction, such as a text to highlight.
        $anchor = explode(':~:', $anchor)[0];

        if (in_array($anchor, ['', 'top', 'manual-content'], strict: true)
            || in_array($anchor, array_column($document->headings, 'anchor'), strict: true)) {
            return true;
        }

        // Extensions and raw HTML may create other anchors.
        return preg_match('/\b(?:id|name)="' . preg_quote(e($anchor), '/') . '"/', $this->pageWithAnchors[$document] ??= $this->markdown->toHtml($document->markdown)) === 1;
    }
}
