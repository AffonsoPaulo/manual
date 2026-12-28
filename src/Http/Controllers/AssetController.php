<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\Request;
use ServeraCloud\Manual\Support\ManualAssets;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the files bundled with the package. The route pattern only accepts plain file names.
 */
final class AssetController {
    private const array TYPES = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'woff2' => 'font/woff2',
    ];

    public function __invoke(Request $request): BinaryFileResponse {
        $file = (string) $request->route('file');
        $path = ManualAssets::path($file);

        abort_unless(is_file($path), 404);

        return response()
            ->file($path, [
                'Content-Type' => self::TYPES[pathinfo($file, PATHINFO_EXTENSION)],
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->setMaxAge(31536000);
    }
}
