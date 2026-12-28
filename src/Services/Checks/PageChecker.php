<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Checks;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Services\PortableUrls;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownRenderer;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Support\Suggestion;
use AffonsoPaulo\Manual\Support\Video;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Everything in a page that will not appear as the author expects. "manual:build" shows it for the whole manual, and
 * the page itself while app.debug is on.
 */
final class PageChecker {
    public function __construct(
        private readonly MarkdownRenderer $renderer,
        private readonly PageFieldChecker $fields,
        private readonly BlockChecker $blocks,
        private readonly MediaLocator $media,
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
        // An address such as "caf%E9.png", from a site that is not in UTF-8, has bytes that are not text.
        return array_map(mb_scrub(...), [
            ...$this->fields->warnings($document, $manifest),
            ...$this->blocks->warnings($document, $manifest),
            ...$this->links($document, $manifest),
            ...$this->images($document),
            ...$this->files($document),
        ]);
    }

    /**
     * Only for "manual:build": who has just made the page knows it.
     *
     * @return list<string>
     */
    public function unfinished(DocumentDescriptor $document): array {
        $text = ManualText::get('stub.content');

        return $document->draft || preg_match('/^' . preg_quote($text, '/') . '\s*$/mu', $document->markdown) !== 1
            ? []
            : [sprintf('the readers see "%s", the text of a new page. Write the content, or use "draft: true" until then.', $text)];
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

            // It has its own warning.
            if (preg_match('~^@images?/~', $written) === 1) {
                continue;
            }

            $warnings[] = 'broken link' . $this->placeOf($written, $document) . ': ' . $written . match (true) {
                $target !== null => Suggestion::sentence($this->section($written, $target)),
                preg_match('~^[^/@\s]+@[^/@\s]+\.[a-z]+$~i', $written) === 1 => sprintf('. Did you mean "mailto:%s"?', $written),
                preg_match('~^(?:www\.|[^/]+\.(?:com|org|net|gov|br|io|dev)(?:/|$))~i', $written) === 1 => sprintf('. Did you mean "https://%s"?', $written),
                preg_match('~\.(?:markdown|mdx)(?:#|$)~i', $written) === 1 => '. The name of a page ends in ".md". Rename the file.',
                // An address of the application that is a page of the manual.
                str_starts_with($written, '/') && $manifest->documentForPublicPath(ManualPathResolver::normalizeRoutePath(explode('#', $written)[0])) !== null => Suggestion::sentence('@' . $written),
                str_starts_with($written, '@/') || str_ends_with(strtolower($written), '.md') || (! str_starts_with($written, '/') && ! str_contains(basename($written), '.')) => Suggestion::sentence($this->page($written, $document, $manifest)),
                default => $this->file($written, $document),
            };
        }

        return $warnings;
    }

    /**
     * Where a link is: its line, or the file of "_includes" it came from.
     */
    private function placeOf(string $written, DocumentDescriptor $document): string {
        // The whole address, as in "(guide.md)", "(<my guide.md>)" and "[guide]: guide.md".
        $encoded = implode('/', array_map(rawurlencode(...), explode('/', $written)));
        $pattern = '~(?:\(|<|\]:[ ]*|=["\']?|#dark=)(?:' . preg_quote($written, '~') . '|' . preg_quote($encoded, '~') . ')(?=[\s)>"\'#?]|$)~m';
        $place = preg_match($pattern, $document->markdown, $matches, PREG_OFFSET_CAPTURE) === 1
            ? $document->placeOf(substr_count($document->markdown, "\n", 0, $matches[0][1]) + 1)
            : null;

        return $place === null ? '' : ' in ' . $place;
    }

    /**
     * The helpers "doc()" and "doc_public()" are already an address here. Without the draft, they are an error, unless
     * another language has the page.
     *
     * @return list<DocumentDescriptor>
     */
    private function draftsInHelpers(DocumentDescriptor $document, ManualManifest $manifest): array {
        $urls = $this->portableUrls->generator();
        $pages = [...$manifest->documents, ...$manifest->others->documents ?? []];
        $published = array_filter($pages, fn(DocumentDescriptor $page): bool => ! $page->draft);

        return array_values(array_filter(
            $pages,
            fn(DocumentDescriptor $page): bool => $page->draft
                && ! in_array($page->routePath, array_column($published, 'routePath'), strict: true)
                && preg_match('~' . preg_quote(ManualUrl::document($page->routePath, $urls), '~') . '(?![\w/%.-])~', $document->markdown) === 1,
        ));
    }

    private function section(string $written, DocumentDescriptor $target): ?string {
        [$path, $anchor] = explode('#', $written, 2);
        $closest = Suggestion::closest($anchor, array_column($target->headings, 'anchor'));

        return $closest === null ? null : $path . '#' . $closest;
    }

    private function page(string $written, DocumentDescriptor $document, ManualManifest $manifest): ?string {
        $root = preg_match('~^@?/~', $written, $matches) === 1 ? $matches[0] : '';
        $written = substr($written, strlen($root));
        $folder = $root !== '' ? '' : $document->sourceDirectoryPath();
        // The page itself tells where it was.
        $address = ManualPathResolver::routePathOf(ManualPathResolver::normalizeRoutePath($folder . '/' . $written));
        $moved = $manifest->documentMovedFrom($address);

        if ($moved !== null && ! $moved->draft) {
            return $root . $this->pathFrom(ManualManifest::looseName($folder), ManualManifest::looseName($moved->relativePath));
        }

        // Written as "clients", which is also the name of a folder.
        $isShort = ! str_ends_with(strtolower($written), '.md') && ! str_contains($written, '#');
        $pages = array_map(
            fn(DocumentDescriptor $page): string => $isShort
                ? (string) preg_replace('~/index\.md$~i', '.md', ManualManifest::looseName($page->relativePath))
                : ManualManifest::looseName($page->relativePath),
            // A page seldom has a link to itself.
            array_values(array_filter([...$manifest->documents, ...$manifest->others->documents ?? []], fn(DocumentDescriptor $page): bool => $page->routePath !== $document->routePath)),
        );
        $closest = Suggestion::closestFile(ManualPathResolver::normalizeRoutePath($folder . '/' . $written) . ($isShort ? '.md' : ''), $pages);

        if ($closest === null) {
            return null;
        }

        $path = $root . $this->pathFrom(ManualManifest::looseName($folder), $closest);

        return $isShort ? substr($path, 0, -3) : $path;
    }

    /**
     * A link to a file that is not in the folder of the files.
     */
    private function file(string $written, DocumentDescriptor $document): string {
        $suggestion = Suggestion::sentence(Suggestion::closestFile($written, $this->fileNames()));
        $isBeside = ! str_starts_with($written, '@') && is_file(dirname($document->absolutePath) . '/' . $written);

        return $suggestion === '' && $isBeside
            ? sprintf('. Put it in the folder "%s" and write "@file/%s".', $this->paths->filesFolder(), basename($written))
            : $suggestion;
    }

    /**
     * @return list<string>  As they are written in a page.
     */
    private function fileNames(): array {
        $folder = $this->paths->filesFolder() . '/';

        return array_map(fn(string $path): string => '@file/' . substr($path, strlen($folder)), $this->files->all());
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
        if (! (bool) $this->config->get('manual.media.enabled', true)) {
            return [];
        }

        // It has its own warning.
        $missing = array_values((array) preg_grep('~^@images?/~', $this->renderer->missingImages($document), PREG_GREP_INVERT));
        $folder = $this->paths->mediaFolder() . '/';
        $names = $missing === [] ? [] : array_map(fn(string $path): string => '@media/' . substr($path, strlen($folder)), preg_grep('/\.(?:vtt|srt)$/i', $this->media->all(), PREG_GREP_INVERT) ?: []);

        return array_map(function(string $written) use ($document, $names): string {
            $place = $this->placeOf($written, $document) . ': ' . $written;

            return match (true) {
                preg_match('~' . BlockChecker::NOT_AN_IMAGE . '~i', $written) === 1 || (in_array($written, $names, strict: true) && ! BlockChecker::isMedia($written)) => sprintf(
                    'broken link%s. Put it in the folder "%s" and write [Text](%s) or [!FILE url="@file/%s"].',
                    $place,
                    $this->paths->filesFolder(),
                    str_contains($written, ' ') ? '<@file/' . basename($written) . '>' : '@file/' . basename($written),
                    basename($written),
                ),
                in_array($written, $names, strict: true) => $this->kindOf($written) . $place . '. The file exists, but what is inside it does not match its extension, or the extension is not in "media.extensions".',
                default => $this->kindOf($written) . $place . Suggestion::sentence(Suggestion::closestFile($written, $names)),
            };
        }, $missing);
    }

    private function kindOf(string $written): string {
        return Video::isFile($written) ? 'missing video' : 'missing image';
    }

    /**
     * @return list<string>
     */
    private function files(DocumentDescriptor $document): array {
        $missing = $this->renderer->missingFiles($document);

        if (! $this->files->enabled()) {
            return array_map(fn(string $written): string => sprintf('"files.enabled" is off in config/manual.php, so this does not open: %s', $written), $missing);
        }

        // The folder is only read when there is something to look for.
        $names = $missing === [] ? [] : $this->fileNames();

        return array_map(fn(string $written): string => 'missing file' . $this->placeOf($written, $document) . ': ' . $written . Suggestion::sentence(Suggestion::closestFile($written, $names)), $missing);
    }
}
