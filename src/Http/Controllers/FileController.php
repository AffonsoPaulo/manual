<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Http\Controllers;

use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\Files\FileLocator;
use AffonsoPaulo\Manual\Services\Files\FileRules;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Services\PageAccess;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the images of the pages and the files to download.
 */
final class FileController {
    public function __construct(
        private readonly MediaLocator $media,
        private readonly FileLocator $files,
        private readonly DocumentScanner $scanner,
        private readonly PageAccess $access,
        private readonly FileRules $rules,
        private readonly ManualPathResolver $paths,
    ) {
    }

    public function __invoke(Request $request): Response {
        $image = $request->route('path');
        // The rule of the first index.md is the one of the whole manual, and then come the ones of the folder and of the file.
        $manual = $this->scanner->middlewareOfTheManual();
        $own = $this->rules->of(
            $image === null ? $this->paths->filesFolder() : $this->paths->mediaFolder(),
            (string) ($image ?? $request->route('file')),
        );
        $middleware = $manual === false || $own === false ? false : array_values(array_unique([...$manual, ...$own]));

        return $this->access->run($request, $middleware, fn(): Response => $this->file($request));
    }

    private function file(Request $request): Response {
        $image = $request->route('path');
        $path = (string) ($image ?? $request->route('file'));
        $file = ($image === null ? $this->files->find($path) : $this->media->find($path) ?? $this->media->findSubtitles($path)) ?? abort(404);
        $headers = ['Content-Type' => $file['type'], 'X-Content-Type-Options' => 'nosniff'];

        if (FileLocator::opensInTheBrowser($file['type'], $path)) {
            $response = response()->file($file['path'], [...$headers, ...match (true) {
                // Its viewer does not work inside a sandbox, and is already isolated from the page.
                $file['type'] === 'application/pdf' => [],
                // The player asks for the file again, which a sandbox does not allow.
                preg_match('~^(?:audio|video)/~', $file['type']) === 1 => ['Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; media-src 'self'"],
                default => $this->sandbox(),
            }]);
        } else {
            $response = response()->download($file['path'], basename($path), [...$headers, ...$this->sandbox()]);
        }

        // Files may sit behind authentication, so only the browser itself may store them. It asks
        // before reusing one, because authors replace files without changing the name.
        $response->setPrivate()->headers->addCacheControlDirective('no-cache');
        // The date alone misses a file replaced by an older one.
        $response->setEtag(sha1(ManualLanguages::current() . '-' . filemtime($file['path']) . '-' . filesize($file['path'])));
        $response->isNotModified($request);

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function sandbox(): array {
        return ['Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox"];
    }
}
