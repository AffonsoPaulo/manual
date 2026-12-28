<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Services\Rendering;

use AffonsoPaulo\Manual\Data\DocumentDescriptor;
use AffonsoPaulo\Manual\Data\ManualManifest;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Support\ManualText;
use AffonsoPaulo\Manual\Support\ManualUrl;
use Closure;
use DOMDocument;
use DOMElement;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

/**
 * What a page points to: other pages, images, videos and files. The page is shown and checked with the same rules.
 */
final class PageReferences {
    public function __construct(
        private readonly ManualPathResolver $paths,
        private readonly MediaLocator $media,
        private readonly Router $router,
    ) {
    }

    /**
     * Links that may lead to a page: not to an image nor to a file to download.
     *
     * @return iterable<array{0: DOMElement, 1: string, 2: string}>
     */
    public function pages(DOMDocument $dom, DocumentDescriptor $document): iterable {
        $folders = [$this->paths->mediaFolder() . '/', $this->paths->filesFolder() . '/'];

        foreach ($this->localReferences($dom, 'a', 'href') as $reference) {
            if (! Str::startsWith((string) $this->pathFromSource($reference[1], $document), $folders)) {
                yield $reference;
            }
        }
    }

    /**
     * Links, images, videos and blocks that point to the folder of the files.
     *
     * @return iterable<array{0: string, 1: string, 2: string, 3: Closure(string, bool): void}>  Path as written, suffix, path from the source folder and what changes the address, with whether the browser shows the file.
     */
    public function files(DOMDocument $dom, DocumentDescriptor $document): iterable {
        $folder = $this->paths->filesFolder() . '/';

        foreach (['a' => 'href', 'img' => 'src'] as $tag => $attribute) {
            foreach ($this->localReferences($dom, $tag, $attribute) as [$node, $path, $suffix]) {
                $resolved = $this->pathFromSource($path, $document);

                if ($resolved !== null && str_starts_with($resolved, $folder)) {
                    yield [$path, $suffix, $resolved, function (string $url, bool $opens) use ($node, $tag, $attribute): void {
                        $node->setAttribute($attribute, $url);

                        // Who opens a file does not lose the page. A zoom opens over it.
                        if ($opens && $tag === 'a' && ! $node->hasAttribute('data-manual-zoom')) {
                            $node->setAttribute('target', '_blank');
                            $node->setAttribute('rel', 'noopener');
                            $node->setAttribute('title', $node->getAttribute('title') ?: Str::ucfirst(ManualText::get('new_tab')));
                        }
                    }];
                }
            }
        }

        foreach (iterator_to_array($dom->getElementsByTagName('div')) as $block) {
            if ($block->getAttribute('data-manual-block') !== 'file') {
                continue;
            }

            $options = (array) json_decode($block->getAttribute('data-options'), true);
            $written = is_string($options['url'] ?? null) ? $options['url'] : '';

            if (preg_match('~^(@files?/[^?#]+)(.*)$~s', $written, $matches) && ($resolved = $this->pathFromSource(rawurldecode($matches[1]), $document)) !== null) {
                yield [$matches[1], $matches[2], $resolved, function (string $url) use ($block, $options, $resolved): void {
                    $block->setAttribute('data-options', (string) json_encode([...$options, 'url' => $url]));
                    $block->setAttribute('data-file', $resolved);
                }];
            }
        }
    }

    /**
     * Images and videos of the page, and links that point to their folder.
     *
     * @return iterable<array{0: DOMElement, 1: string, 2: string, 3: string, 4: string}>  Node, attribute, path as written, suffix and path from the source folder.
     */
    public function images(DOMDocument $dom, DocumentDescriptor $document): iterable {
        $folder = $this->paths->mediaFolder() . '/';
        $files = $this->paths->filesFolder() . '/';

        foreach (['img' => 'src', 'a' => 'href'] as $tag => $attribute) {
            foreach ($this->localReferences($dom, $tag, $attribute) as [$node, $path, $suffix]) {
                $resolved = $this->pathFromSource($path, $document);

                if ($resolved !== null && (str_starts_with($resolved, $files)
                    // The folder of the files may be inside this one, or around it.
                    ? str_starts_with($folder, $files) && str_starts_with($resolved, $folder)
                    : $tag === 'img' || str_starts_with($resolved, $folder))) {
                    yield [$node, $attribute, $path, $suffix, $resolved];
                }
            }
        }
    }

    /**
     * Path from the source folder of an image written in the page, or null when it is not in the manual.
     */
    public function imagePath(string $reference, DocumentDescriptor $document): ?string {
        return preg_match('~^(?:[a-z][a-z0-9+\-.]*:|//)~i', $reference) || ! preg_match('/^[^?#]+/', $reference, $matches)
            ? null
            : $this->pathFromSource(rawurldecode($matches[0]), $document);
    }

    /**
     * What is written in "#dark=": a full address, @media/ or a path from the folder of the light image.
     */
    public function darkReference(string $light, string $written, DocumentDescriptor $document): ?string {
        if (preg_match('~^https?://~i', $written)) {
            return $written;
        }

        // Any other scheme could run a script or leave the site without the author noticing.
        if ($written === '' || preg_match('~^(?:[a-z][a-z0-9+\-.]*:|//)~i', $written)) {
            return null;
        }

        $reference = preg_match('~^@media/~', $written) ? $written : preg_replace('~[^/]*$~', '', explode('?', $light)[0]) . $written;
        $path = $this->imagePath($reference, $document);

        return $path === null || ($this->media->find($path) !== null && $this->media->hasExactName($path)) ? $reference : null;
    }

    /**
     * A page that is not translated is found in the other languages, where the reader will see it.
     */
    public function resolveLinkedDocument(ManualManifest $manifest, DocumentDescriptor $document, string $path): ?DocumentDescriptor {
        $target = $this->linkedDocumentIn($manifest, $document, $path);

        if ($target !== null || $manifest->others === null) {
            return $target;
        }

        $target = $this->linkedDocumentIn($manifest->others, $document, $path);

        // The translation may have another file name and the same address.
        return $target === null ? null : $manifest->documentForRoute($target->routePath) ?? $target;
    }

    /**
     * Resolves a path against the directory of the document, or the source root when it starts with "@/" or "/".
     */
    public function resolveRelativePath(DocumentDescriptor $document, string $path): string {
        return ManualPathResolver::normalizeRoutePath(
            preg_match('~^@?/~', $path) === 1 ? ltrim($path, '@') : $document->sourceDirectoryPath() . '/' . $path,
        );
    }

    /**
     * GitHub and editors keep the accents in the address of a section, as in "#instalação". The same link works here.
     *
     * @param  string  $suffix  Query and fragment of a link.
     */
    public function toExistingSection(DocumentDescriptor $document, string $suffix): string {
        [$query, $fragment] = array_pad(explode('#', $suffix, 2), 2, '');
        $written = rawurldecode($fragment);
        $anchor = Str::slug($written);
        $anchors = array_column($document->headings, 'anchor');

        return ! in_array($written, $anchors, strict: true) && in_array($anchor, $anchors, strict: true)
            ? $query . '#' . $anchor
            : $suffix;
    }

    /**
     * Whether a link that leads to no file of a page is a mistake, and not an address of the application.
     */
    public function isMissing(string $path, DocumentDescriptor $document, ManualManifest $manifest): bool {
        // A file beside the page, such as "template.xlsx", is never served. Addresses of the application start with "/".
        if (str_ends_with(strtolower($path), '.md') || str_starts_with($path, '@/') || (! str_starts_with($path, '/') && preg_match('/\.[a-z][a-z0-9]{1,4}$/i', $path) === 1)) {
            return true;
        }

        $prefix = rtrim('/' . ManualUrl::prefix(), '/');
        $address = $this->addressFrom($prefix . '/' . ($document->routePath === '' ? 'index' : $document->routePath), $path);

        // Without a prefix, any address may be of the application. In a domain of its own, only the ones that start with "/".
        if ($prefix === '' ? ManualUrl::domain() === null || str_starts_with($path, '/') : ! str_starts_with($address, $prefix . '/')) {
            return $prefix !== '' && $address !== $prefix && $this->forgotTheRoot($path, $manifest);
        }

        return ! $this->isOfTheManual(substr($address, strlen($prefix)), $manifest) && ! $this->isOfTheApplication($address, ManualUrl::domain());
    }

    /**
     * Whether an address such as "/orders" is of the application, and the manual is in a domain of its own.
     */
    public function isElsewhere(string $path, ManualManifest $manifest): bool {
        if (ManualUrl::domain() === null || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return false;
        }

        $prefix = ManualUrl::prefix();

        return $prefix === '' ? ! $this->isOfTheManual($path, $manifest) : ! str_starts_with($path . '/', '/' . $prefix . '/');
    }

    /**
     * "/guide/install" is an address of the application, which has nothing there, and "@/guide/install" is a page.
     */
    private function forgotTheRoot(string $path, ManualManifest $manifest): bool {
        $route = ManualPathResolver::normalizeRoutePath($path);

        return str_starts_with($path, '/') && $route !== '' && $manifest->documentForPublicPath($route) !== null
            && ! file_exists(public_path($route)) && ! $this->isOfTheApplication('/' . $route, null);
    }

    /**
     * Whether an address, without the prefix, is of a page or of one of the folders of the manual, such as "_files".
     */
    private function isOfTheManual(string $address, ManualManifest $manifest): bool {
        // The address of an "index.md" leads to its section.
        $route = (string) preg_replace('~(?:^|/)index$~', '', ManualPathResolver::normalizeRoutePath($address));

        return $route === '' || str_starts_with($route, '_')
            || $manifest->documentForPublicPath($route) !== null
            || $manifest->documentMovedFrom($route) !== null;
    }

    /**
     * The application may have a route of its own below the prefix of the manual, but not in the domain of the manual.
     */
    private function isOfTheApplication(string $address, ?string $domain): bool {
        try {
            $request = Request::create('http://' . ($domain ?? 'localhost') . $address);
        } catch (BadRequestException) {
            return false; // With a "\" or a space at the end.
        }

        // Not match(), which would write the parameters of this address in the route of the current request.
        [$last, $first] = Collection::make($this->router->getRoutes()->get('GET'))->partition(fn(Route $route): bool => $route->isFallback);
        $route = $first->concat($last)->first(fn(Route $route): bool => ($domain === null || $route->getDomain() === $domain) && $route->matches($request));

        return $route !== null && $route->getName() !== 'manual.document';
    }

    /**
     * Where a browser goes from an address.
     */
    private function addressFrom(string $current, string $path): string {
        $segments = [];

        foreach (explode('/', str_starts_with($path, '/') ? $path : dirname($current) . '/' . $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return '/' . implode('/', $segments);
    }

    private function pathFromSource(string $path, DocumentDescriptor $document): ?string {
        if (str_starts_with($path, '/') || preg_match('~^@(?:media|files?)/+$~', $path)) {
            return null;
        }

        $resolved = preg_match('~^@(media|files?)/+(.*)$~s', $path, $matches)
            ? ($matches[1] === 'media' ? $this->paths->mediaFolder() : $this->paths->filesFolder()) . '/' . $matches[2]
            : $this->resolveRelativePath($document, $path);

        return $resolved === '' ? null : $resolved;
    }

    /**
     * References without a scheme or host, split into the decoded path and the untouched
     * query and fragment. Markdown percent-encodes accents and spaces, file names do not.
     *
     * @return iterable<array{0: DOMElement, 1: string, 2: string}>
     */
    private function localReferences(DOMDocument $dom, string $tag, string $attribute): iterable {
        foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) {
            $reference = trim($node->getAttribute($attribute));

            if (preg_match('~^(?:[a-z][a-z0-9+\-.]*:|//)~i', $reference)
                || ! preg_match('/^([^?#]+)(.*)$/s', $reference, $matches)) {
                continue;
            }

            yield [$node, rawurldecode($matches[1]), $matches[2]];
        }
    }

    private function linkedDocumentIn(ManualManifest $manifest, DocumentDescriptor $document, string $path): ?DocumentDescriptor {
        $target = $this->resolveRelativePath($document, $path);

        if (str_ends_with(strtolower($path), '.md')) {
            return $manifest->documentForRelativePath($target);
        }

        if (str_starts_with($path, '/')) {
            return null;
        }

        return $manifest->documentForRelativePath($target . '.md')
            ?? $manifest->directoryIndexDocuments[$target]
            ?? $manifest->documentForRelativePath(ltrim($target . '/index.md', '/'))
            // With the address of the page, when it is not the one of the file.
            ?? (str_starts_with($path, '@/') ? $manifest->documentForRoute($target) : null);
    }
}
