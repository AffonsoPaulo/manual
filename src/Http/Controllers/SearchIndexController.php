<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Http\Controllers;

use AffonsoPaulo\Manual\Services\ManualRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class SearchIndexController extends Controller {
    public function __invoke(Request $request, ManualRepository $manual): JsonResponse {
        abort_unless((bool) config('manual.search.enabled', true), 404);

        $index = $manual->searchIndex();
        $response = response()->json($index);
        // The index can be large: browsers only download it again when a document changes.
        $response->setPrivate()->setEtag(sha1((string) json_encode($index['documents'])));
        // Asked again each time: what the reader can open may have changed.
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }
}
