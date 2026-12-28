<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ServeraCloud\Manual\Exceptions\DocumentNotFoundException;
use ServeraCloud\Manual\Exceptions\ManualException;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Services\PageAccess;
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Support\ManualText;
use ServeraCloud\Manual\Support\ManualUrl;
use Symfony\Component\HttpFoundation\Response;

final class DocumentController extends Controller {
    public function __construct(private readonly PageAccess $access) {
    }

    public function __invoke(Request $request, ManualRepository $manual): Response {
        // By name: the prefix may have parameters of its own.
        $path = trim((string) $request->route('path'), '/');

        // A page without a translation is shown in a language that has it.
        foreach (ManualLanguages::byPreference() as $language) {
            $response = ManualLanguages::using($language, fn(): ?Response => $this->page($request, $manual, $path));

            if ($response !== null) {
                return $response;
            }
        }

        // Only then an old address: it may be the one of a page that another language still has.
        foreach (ManualLanguages::byPreference() as $language) {
            $target = ManualLanguages::using($language, fn(): ?array => $manual->movedPage($path));

            if ($target !== null) {
                return $this->access->run($request, $target['middleware'], fn(): Response => redirect()->to($target['url']));
            }
        }

        return $this->notFound($request, $manual, $path);
    }

    private function page(Request $request, ManualRepository $manual, string $path): ?Response {
        try {
            $page = $manual->page($path);
        } catch (DocumentNotFoundException) {
            // Without a root index.md, the manual opens on its first page.
            $target = $path === '' ? $manual->firstPage() : null;

            return $target === null ? null : $this->access->run($request, $target['middleware'], fn(): Response => redirect()->to($target['url']));
        } catch (ManualException $exception) {
            return $this->error($request, $manual, $exception);
        }

        $view = $page->document->isHomePage() && ($page->document->frontMatter['layout'] ?? null) === 'home' ? 'manual::home' : ((string) config('manual.view') ?: 'manual::page');

        return $this->access->run($request, $page->middleware, fn(): Response => response()->view($view, [
            'page' => $page,
            'siteTitle' => $page->siteTitle,
            'document' => $page->document,
            'navigation' => $page->navigation,
            'breadcrumbs' => $page->breadcrumbs,
            'previousPage' => $page->previous,
            'nextPage' => $page->next,
            'searchEndpoint' => $page->searchEndpoint,
            'problems' => $page->problems,
            'warnings' => $page->warnings,
            'version' => $page->version,
            'sectionColor' => $page->sectionColor,
            'sectionColors' => $page->sectionColors,
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
        ]));
    }

    private function notFound(Request $request, ManualRepository $manual, string $path): Response {
        $isHome = $path === '';

        // Without a prefix or a domain this route catches every unknown URL of the application,
        // so the 404 page of the application is shown.
        if ($request->expectsJson() || (! $isHome && ! ManualUrl::isApart())) {
            abort(404);
        }

        return response()->view($isHome ? 'manual::empty' : 'manual::not-found', [
            ...$manual->layout(),
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
            'homeUrl' => route('manual.document'),
            'path' => $path,
            // The pages of a manual that got "languages" later.
            'hasPagesOutside' => $isHome && ManualLanguages::all() !== [] && glob(app(ManualPathResolver::class)->rootPath() . '/*.md') !== [],
            'sourcePath' => rtrim((trim((string) config('manual.source_path')) ?: 'docs/manual') . '/' . ManualLanguages::current(), '/'),
        ], 404);
    }

    private function error(Request $request, ManualRepository $manual, ManualException $exception): Response {
        $debug = (bool) config('app.debug', false);

        if ($request->expectsJson()) {
            return response()->json(['message' => $debug ? $exception->getMessage() : ManualText::get('error_public')], 500);
        }

        return response()->view('manual::error', [
            ...$manual->layout(),
            'assetsEnabled' => (bool) config('manual.assets.enabled', true),
            'homeUrl' => route('manual.document'),
            'debug' => $debug,
            'message' => $debug ? $exception->getMessage() : ManualText::get('error_public'),
        ], 500);
    }
}
