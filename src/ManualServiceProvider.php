<?php

declare(strict_types=1);

namespace ServeraCloud\Manual;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ServeraCloud\Manual\Console\BuildManualCommand;
use ServeraCloud\Manual\Console\ClearManualCommand;
use ServeraCloud\Manual\Console\InitDocCommand;
use ServeraCloud\Manual\Console\MakeDocCommand;
use ServeraCloud\Manual\Http\Controllers\AssetController;
use ServeraCloud\Manual\Http\Controllers\DocumentController;
use ServeraCloud\Manual\Http\Controllers\FileController;
use ServeraCloud\Manual\Http\Controllers\SearchIndexController;
use ServeraCloud\Manual\Http\Middleware\SetManualLanguage;
use ServeraCloud\Manual\Services\ContentMetadataExtractor;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\FrontMatterParser;
use ServeraCloud\Manual\Services\ImageLocator;
use ServeraCloud\Manual\Services\ManualCache;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Services\MarkdownEngine;
use ServeraCloud\Manual\Services\MarkdownHelperResolver;
use ServeraCloud\Manual\Services\MarkdownRenderer;
use ServeraCloud\Manual\Services\PageAccess;
use ServeraCloud\Manual\Services\PortableUrls;
use ServeraCloud\Manual\Services\SearchIndexer;
use ServeraCloud\Manual\Services\SharedFolders;
use ServeraCloud\Manual\Support\ManualAssets;
use ServeraCloud\Manual\Support\ManualUrl;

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
        $imagesEnabled = (bool) config('manual.images.enabled', true);
        // Not make(): the shared instance would keep the configuration of the boot for every request of Octane.
        $paths = $this->app->build(ManualPathResolver::class);
        $filesConstraint = (bool) config('manual.files.enabled', true) ? preg_quote($paths->filesFolder(), '#') . '/.+' : null;
        $imagesExtensions = (array) config('manual.images.extensions', ImageLocator::EXTENSIONS);

        $imageConstraint = preg_quote($paths->imagesFolder(), '#') . '/.*\.(' . implode('|', array_map($this->caseInsensitivePattern(...), $imagesExtensions)) . ')';

        // Public files of the package itself: no session, no authentication.
        Route::get(ltrim($prefix . '/_manual/assets/{file}', '/'), AssetController::class)
            ->where('file', ManualAssets::FILE_PATTERN)
            ->name('manual.asset');

        Route::middleware([...(array) config('manual.middleware', ['web']), SetManualLanguage::class])
            ->as('manual.')
            ->group(function () use ($prefix, $searchEnabled, $searchEndpoint, $imagesEnabled, $imageConstraint, $filesConstraint): void {
                $register = function () use ($searchEnabled, $searchEndpoint, $imagesEnabled, $imageConstraint, $filesConstraint): void {
                    if ($searchEnabled && $searchEndpoint !== '') {
                        Route::get($searchEndpoint, SearchIndexController::class)->name('search');
                    }

                    if ($imagesEnabled) {
                        Route::get('/{path}', FileController::class)
                            ->where('path', $imageConstraint)
                            ->name('image');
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
