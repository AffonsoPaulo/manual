<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ServeraCloud\Manual\Exceptions\DocumentNotFoundException;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualText;
use Symfony\Component\HttpFoundation\Response;

final class DocumentController extends Controller {
    public function __invoke(Request $request, ManualRepository $manual, ?string $path = null): Response {
        try {
            $page = $manual->page($path ?? '');
        } catch (DocumentNotFoundException) {
            return $this->notFound($request, $manual, trim($path ?? '', '/') === '');
        } catch (ManualException $exception) {
            return $this->error($request, $manual, $exception);
        }

        return response()->view((string) config('manual.view', 'manual::page'), [
            'page' => $page,
            'siteTitle' => $page->siteTitle,
            'document' => $page->document,
            'navigation' => $page->navigation,
            'breadcrumbs' => $page->breadcrumbs,
            'previousPage' => $page->previous,
            'nextPage' => $page->next,
            'searchEndpoint' => $page->searchEndpoint,
            'problems' => $page->problems,
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
        ]);
    }

    private function notFound(Request $request, ManualRepository $manual, bool $isHome): Response {
        $firstPage = $isHome ? $manual->firstPageUrl() : null;

        if ($firstPage !== null) {
            return redirect()->to($firstPage);
        }

        // Without a prefix this route catches every unknown URL of the application,
        // so the 404 page of the application is shown.
        if ($request->expectsJson() || (! $isHome && trim((string) config('manual.route_prefix', 'manual'), '/') === '')) {
            abort(404);
        }

        return response()->view($isHome ? 'manual::empty' : 'manual::not-found', [
            ...$manual->layout(),
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
            'homeUrl' => route('manual.document'),
            'sourcePath' => (string) config('manual.source_path', 'docs/manual'),
        ], 404);
    }

    private function error(Request $request, ManualRepository $manual, ManualException $exception): Response {
        if ((bool) config('manual.strict', false)) {
            report($exception); // Otherwise the scanner already reported it, once per change.
        }

        $debug = (bool) config('app.debug', false);

        if ($request->expectsJson()) {
            return response()->json(['message' => $debug ? $exception->getMessage() : ManualText::get('error_public')], 500);
        }

        return response()->view('manual::error', [
            ...$manual->layout(),
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
            'homeUrl' => route('manual.document'),
            // In strict mode one invalid document takes the whole manual down.
            'wholeManual' => (bool) config('manual.strict', false),
            'debug' => $debug,
            'message' => $debug ? $exception->getMessage() : ManualText::get('error_public'),
        ], 500);
    }
}
