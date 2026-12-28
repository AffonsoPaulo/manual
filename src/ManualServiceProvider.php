<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual;

use AffonsoPaulo\Manual\Console\BuildManualCommand;
use AffonsoPaulo\Manual\Console\ClearManualCommand;
use AffonsoPaulo\Manual\Console\InitDocCommand;
use AffonsoPaulo\Manual\Console\MakeDocCommand;
use AffonsoPaulo\Manual\Http\Controllers\AssetController;
use AffonsoPaulo\Manual\Http\Controllers\DocumentController;
use AffonsoPaulo\Manual\Http\Controllers\FileController;
use AffonsoPaulo\Manual\Http\Controllers\SearchIndexController;
use AffonsoPaulo\Manual\Http\Controllers\WebManifestController;
use AffonsoPaulo\Manual\Http\Middleware\SetManualLanguage;
use AffonsoPaulo\Manual\Services\Checks\ReferenceChecker;
use AffonsoPaulo\Manual\Services\Content\ContentMetadataExtractor;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Services\Content\MarkdownHelperResolver;
use AffonsoPaulo\Manual\Services\Files\MediaLocator;
use AffonsoPaulo\Manual\Services\Files\SharedFolders;
use AffonsoPaulo\Manual\Services\ManualCache;
use AffonsoPaulo\Manual\Services\ManualPathResolver;
use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Services\PageAccess;
use AffonsoPaulo\Manual\Services\PortableUrls;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownEngine;
use AffonsoPaulo\Manual\Services\Rendering\MarkdownRenderer;
use AffonsoPaulo\Manual\Services\SearchIndexer;
use AffonsoPaulo\Manual\Support\ManualAssets;
use AffonsoPaulo\Manual\Support\ManualUrl;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ManualServiceProvider extends ServiceProvider {
    public function register(): void {
        $this->mergeConfigFrom($this->packagePath('config/manual.php'), 'manual');

        // One of each for a request. Under Octane, the next one has its own configuration, addresses and reader.
        foreach ([
            FrontMatterParser::class,
            MarkdownEngine::class,
            ContentMetadataExtractor::class,
            ManualPathResolver::class,
            DocumentScanner::class,
            PortableUrls::class,
            SharedFolders::class,
            MarkdownRenderer::class,
            ReferenceChecker::class,
            MarkdownHelperResolver::class,
            ManualCache::class,
            SearchIndexer::class,
            PageAccess::class,
            ManualRepository::class,
        ] as $service) {
            $this->app->scoped($service);
        }
    }

    public function boot(): void {
        $this->loadViewsFrom($this->packagePath('resources/views'), 'manual');
        $this->loadTranslationsFrom($this->packagePath('resources/lang'), 'manual');

        $this->publishes([
            $this->packagePath('config/manual.php') => config_path('manual.php'),
        ], 'manual-config');

        $this->publishes([
            $this->packagePath('resources/views') => resource_path('views/vendor/manual'),
        ], 'manual-views');

        $this->publishes([
            $this->packagePath('resources/lang') => $this->app->langPath('vendor/manual'),
        ], 'manual-lang');

        $this->publishes([
            $this->packagePath('src/Console/stubs/make-doc.md') => base_path('stubs/manual/make-doc.md'),
        ], 'manual-stubs');

        $this->publishes([
            $this->packagePath('resources/dist') => public_path('vendor/manual'),
        ], 'manual-assets');

        if ($this->app->runningInConsole()) {
            $this->commands([
                BuildManualCommand::class,
                ClearManualCommand::class,
                InitDocCommand::class,
                MakeDocCommand::class,
            ]);
        }

        $this->app->booted(function (): void {
            $this->registerRoutes();
        });
    }

    private function registerRoutes(): void {
        $prefix = ManualUrl::prefix();
        $searchEnabled = (bool) config('manual.search.enabled', true);
        $searchEndpoint = trim((string) config('manual.search.endpoint', '_manual/search.json'), '/');
        $mediaEnabled = (bool) config('manual.media.enabled', true);
        // Not make(): the shared instance would keep the configuration of the boot for every request of Octane.
        $paths = $this->app->build(ManualPathResolver::class);
        $filesConstraint = (bool) config('manual.files.enabled', true) ? preg_quote($paths->filesFolder(), '#') . '/.+' : null;
        $mediaExtensions = [...(array) config('manual.media.extensions', MediaLocator::EXTENSIONS), 'vtt'];

        $mediaConstraint = preg_quote($paths->mediaFolder(), '#') . '/.*\.(' . implode('|', array_map($this->caseInsensitivePattern(...), $mediaExtensions)) . ')';

        $domain = ManualUrl::domain();
        $assets = ltrim($prefix . '/_manual/assets/{file}', '/');

        // Public files of the package itself: no session, no authentication. In every domain, because a view of the
        // application may use them, and fonts do not open from another one.
        Route::get($assets, AssetController::class)
            ->where('file', ManualAssets::FILE_PATTERN)
            ->name('manual.asset');

        if ($domain !== null) {
            // Otherwise the route of the pages would answer first.
            Route::domain($domain)->get($assets, AssetController::class)->where('file', ManualAssets::FILE_PATTERN);
        }

        ($domain === null ? Route::getFacadeRoot() : Route::domain($domain))->middleware([...(array) config('manual.middleware', ['web']), SetManualLanguage::class])
            ->as('manual.')
            ->group(function () use ($prefix, $searchEnabled, $searchEndpoint, $mediaEnabled, $mediaConstraint, $filesConstraint): void {
                $register = function () use ($searchEnabled, $searchEndpoint, $mediaEnabled, $mediaConstraint, $filesConstraint): void {
                    if ($searchEnabled && $searchEndpoint !== '') {
                        Route::get($searchEndpoint, SearchIndexController::class)->name('search');
                    }

                    Route::get('_manual/manifest.webmanifest', WebManifestController::class)->name('manifest');

                    if ($mediaEnabled) {
                        Route::get('/{path}', FileController::class)
                            ->where('path', $mediaConstraint)
                            ->name('media');
                    }

                    if ($filesConstraint !== null) {
                        // Another name for the parameter: two routes with the same address would be only one.
                        Route::get('/{file}', FileController::class)
                            ->where('file', $filesConstraint)
                            ->name('file');
                    }

                    Route::get('/{path?}', DocumentController::class)
                        ->where('path', '.*')
                        ->name('document');
                };

                if ($prefix === '') {
                    $register();

                    return;
                }

                Route::prefix($prefix)->group($register);
            });

        if ($domain !== null) {
            $this->putFirst($domain);
        }
    }

    /**
     * The "/" of the application answers in every domain, and Laravel 12 stops at the first route that fits.
     */
    private function putFirst(string $domain): void {
        $routes = Route::getRoutes();

        // The ones of "route:cache" were put in order when it ran.
        if (! $routes instanceof RouteCollection) {
            return;
        }

        [$ours, $others] = Collection::make($routes->getRoutes())->partition(fn(RoutingRoute $route): bool => $route->getDomain() === $domain);
        $ordered = new RouteCollection();
        $ours->concat($others)->each($ordered->add(...));
        Route::setRoutes($ordered);
    }

    /**
     * Route requirements cannot carry an inline "i" flag through every route compiler.
     */
    private function caseInsensitivePattern(string $extension): string {
        $pattern = '';

        foreach (str_split($extension) as $character) {
            $pattern .= ctype_alpha($character)
                ? '[' . strtolower($character) . strtoupper($character) . ']'
                : preg_quote($character, '#');
        }

        return $pattern;
    }

    private function packagePath(string $path): string {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . $path;
    }
}
