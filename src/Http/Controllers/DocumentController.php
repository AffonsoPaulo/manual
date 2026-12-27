<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use ServeraCloud\Manual\Exceptions\DocumentNotFoundException;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualText;

final class DocumentController extends Controller {
    public function __invoke(Request $request, ManualRepository $manual, ?string $path = null): Response {
        try {
            $page = $manual->page($path ?? '');
        } catch (DocumentNotFoundException) {
            // Without a prefix this route catches every unknown URL of the application,
            // so its own 404 handling applies.
            if ($request->expectsJson() || trim((string) config('manual.route_prefix', 'manual'), '/') === '') {
                abort(404);
            }

            return response()->view('manual::not-found', [
                'siteTitle' => (string) config('manual.site_title', 'Documentation'),
                'homeUrl' => route('manual.document'),
            ], 404);
        } catch (ManualException $exception) {
            report($exception);

            return response()->view('manual::error', [
                'siteTitle' => (string) config('manual.site_title', 'Documentation'),
                'message' => $this->publicErrorMessage($exception),
            ], 500);
        }

        return response()->view((string) config('manual.view', 'manual::page'), [
            'page' => $page,
            'document' => $page->document,
            'navigation' => $page->navigation,
            'breadcrumbs' => $page->breadcrumbs,
            'previousPage' => $page->previous,
            'nextPage' => $page->next,
            'siteTitle' => $page->siteTitle,
            'searchEndpoint' => $page->searchEndpoint,
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
        ]);
    }

    private function publicErrorMessage(ManualException $exception): string {
        return (bool) config('app.debug', false)
            ? $exception->getMessage()
            : ManualText::get('error_public');
    }
}
