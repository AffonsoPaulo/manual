<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\Request;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\FileLocator;
use ServeraCloud\Manual\Services\ImageLocator;
use ServeraCloud\Manual\Services\PageAccess;
use ServeraCloud\Manual\Support\ManualLanguages;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the images of the pages and the files to download.
 */
final class FileController {
    public function __construct(
        private readonly ImageLocator $images,
        private readonly FileLocator $files,
        private readonly DocumentScanner $scanner,
        private readonly PageAccess $access,
    ) {
    }

    public function __invoke(Request $request): Response {
        // The rule of the first index.md is the one of the whole manual, and these files are of the whole manual.
        return $this->access->run($request, $this->scanner->middlewareOfTheManual(), fn(): Response => $this->file($request));
    }

    private function file(Request $request): Response {
        $image = $request->route('path');
        $path = (string) ($image ?? $request->route('file'));
        $file = ($image === null ? $this->files->find($path) : $this->images->find($path)) ?? abort(404);
        $headers = ['Content-Type' => $file['type'], 'X-Content-Type-Options' => 'nosniff'];

        if ($this->opensInTheBrowser($file['type'], $path)) {
            // The viewer of PDF files does not work inside a sandbox, and is already isolated from the page.
            $response = response()->file($file['path'], $file['type'] === 'application/pdf' ? $headers : [...$headers, ...$this->sandbox()]);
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
     * SVG and HTML can carry scripts. The detected type decides, whatever the extension says.
     */
    private function opensInTheBrowser(string $type, string $path): bool {
        return preg_match('~^(?:image/(?!svg)|audio/|video/|application/pdf$)~', $type) === 1
            && strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'svg';
    }

    /**
     * @return array<string, string>
     */
    private function sandbox(): array {
        return ['Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox"];
    }
}
