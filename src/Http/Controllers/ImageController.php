<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use finfo;
use Illuminate\Http\Request;
use ServeraCloud\Manual\Services\ManualPathResolver;
use Symfony\Component\HttpFoundation\Response;

final class ImageController {
    public function __construct(
        private readonly ManualPathResolver $pathResolver,
    ) {
    }

    public function __invoke(Request $request, string $path): Response {
        if (! (bool) config('manual.images.enabled', true)) {
            abort(404);
        }

        if (str_contains($path, "\0")) {
            abort(404);
        }

        $segments = explode('/', str_replace('\\', '/', $path));

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                abort(404);
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $allowedExtensions = array_map(
            strtolower(...),
            (array) config('manual.images.extensions', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico']),
        );

        if (! in_array($extension, $allowedExtensions, strict: true)) {
            abort(404);
        }

        $sourcePath = $this->pathResolver->sourcePath();
        $absolutePath = rtrim($sourcePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);

        if (! is_file($absolutePath)) {
            abort(404);
        }

        $imagesPath = $this->pathResolver->imagesPath();
        $realImagesPath = realpath($imagesPath);
        $realAbsolutePath = realpath($absolutePath);

        if ($realImagesPath === false || $realAbsolutePath === false) {
            abort(404);
        }

        $normalizedBase = rtrim($realImagesPath, DIRECTORY_SEPARATOR);

        if ($realAbsolutePath !== $normalizedBase
            && ! str_starts_with($realAbsolutePath, $normalizedBase . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($absolutePath) ?: 'application/octet-stream';

        if (! str_starts_with($mimeType, 'image/')) {
            abort(404);
        }

        $headers = [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ];

        // SVG can carry scripts. The detected type decides, whatever the extension says.
        $response = $extension === 'svg' || str_starts_with($mimeType, 'image/svg')
            ? response()->download($absolutePath, basename($absolutePath), $headers)
            : response()->file($absolutePath, $headers);

        // Images may sit behind authentication, so only the browser itself may store them. It asks
        // before reusing one, because authors replace files without changing the name.
        $response->setPrivate()->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }
}
