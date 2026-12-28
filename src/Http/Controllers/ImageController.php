<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\Request;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\ImageLocator;
use ServeraCloud\Manual\Services\PageAccess;
use ServeraCloud\Manual\Support\ManualLanguages;
use Symfony\Component\HttpFoundation\Response;

final class ImageController {
    public function __construct(
        private readonly ImageLocator $images,
        private readonly DocumentScanner $scanner,
        private readonly PageAccess $access,
    ) {
    }

    public function __invoke(Request $request): Response {
        // The rule of the first index.md is the one of the whole manual, and the images are of the whole manual.
        return $this->access->run($request, $this->scanner->scanPortable()->middlewareOf('index.md'), fn(): Response => $this->image($request));
    }

    private function image(Request $request): Response {
        $path = (string) $request->route('path');
        $image = $this->images->find($path) ?? abort(404);

        $headers = [
            'Content-Type' => $image['type'],
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ];

        // SVG can carry scripts. The detected type decides, whatever the extension says.
        $response = str_starts_with($image['type'], 'image/svg') || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg'
            ? response()->download($image['path'], basename($path), $headers)
            : response()->file($image['path'], $headers);

        // Images may sit behind authentication, so only the browser itself may store them. It asks
        // before reusing one, because authors replace files without changing the name.
        $response->setPrivate()->headers->addCacheControlDirective('no-cache');
        // The date alone misses a file replaced by an older one.
        $response->setEtag(sha1(ManualLanguages::current() . '-' . filemtime($image['path']) . '-' . filesize($image['path'])));
        $response->isNotModified($request);

        return $response;
    }
}
