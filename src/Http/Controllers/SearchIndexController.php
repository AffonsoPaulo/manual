<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualText;

final class SearchIndexController extends Controller {
    public function __invoke(ManualRepository $manual): JsonResponse {
        abort_unless((bool) config('manual.search.enabled', true), 404);

        try {
            return response()->json($manual->searchIndex());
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
