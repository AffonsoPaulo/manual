<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use ServeraCloud\Manual\Support\Favicon;
use ServeraCloud\Manual\Support\ManualUrl;

/**
 * What a phone asks for when the manual is added to its home screen.
 */
final class WebManifestController extends Controller {
    public function __invoke(): JsonResponse {
        $icons = Favicon::installed();
        abort_if($icons === [], 404);

        return response()->json([
            'name' => (string) config('manual.site_title', 'Documentation'),
            'short_name' => config('manual.site_short_title') ?: (string) config('manual.site_title', 'Documentation'),
            'start_url' => ManualUrl::document(''),
            'scope' => ManualUrl::document(''),
            'display' => 'standalone',
            'icons' => $icons,
        ], headers: ['Content-Type' => 'application/manifest+json'], options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
