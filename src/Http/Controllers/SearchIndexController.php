<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualText;

final class SearchIndexController extends Controller {
    public function __invoke(Request $request, ManualRepository $manual): JsonResponse {
        abort_unless((bool) config('manual.search.enabled', true), 404);

        try {
            $index = $manual->searchIndex();
            $response = response()->json($index);
            // The index can be large: browsers only download it again when a document changes.
            $response->setPrivate()->setEtag(sha1((string) json_encode($index['documents'])));
            $response->isNotModified($request);

            return $response;
        } catch (ManualException $exception) {
            report($exception);

            return response()->json([
                'message' => $this->publicErrorMessage($exception),
            ], 500);
        }
    }

    private function publicErrorMessage(ManualException $exception): string {
        return (bool) config('app.debug', false)
            ? $exception->getMessage()
            : ManualText::get('error_public_search');
    }
}
