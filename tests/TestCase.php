<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Sleep;
use Orchestra\Testbench\TestCase as Orchestra;
use ServeraCloud\Manual\ManualServiceProvider;
use ServeraCloud\Manual\Services\ManualRepository;

abstract class TestCase extends Orchestra {
    protected string $docsPath;

    protected Filesystem $files;

    protected function getPackageProviders($app): array {
        return [ManualServiceProvider::class];
    }

    protected function defineEnvironment($app): void {
        // The shared folder of the testbench cannot be written by parallel runs on Windows.
        $app['config']->set('view.compiled', $this->compiledViewsPath());
        $app['config']->set('cache.default', 'array');
        $app['config']->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $app['config']->set('app.debug', true);
        $app['config']->set('app.locale', 'pt_BR');
        $app['config']->set('manual.cache_store', 'array');
        $app['config']->set('manual.site_title', 'Manual de Testes');
    }

    protected function setUp(): void {
        parent::setUp();
        Sleep::fake(); // "manual:build" waits for files that have just been saved.

        $this->files = new Filesystem();
        $this->useManualSourcePath($this->createTempDirectory());
    }

    protected function tearDown(): void {
        $this->files->deleteDirectory($this->docsPath);

        parent::tearDown();
    }

    protected function writeDoc(string $relativePath, string $contents): void {
        $path = $this->docsPath . '/' . ltrim($relativePath, '/');
        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $contents);
    }

    protected function writeImage(string $relativePath): void {
        $this->files->ensureDirectoryExists(dirname($this->docsPath . '/_images/' . $relativePath));
        $this->files->put(
            $this->docsPath . '/_images/' . $relativePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='),
        );
    }

    /**
     * What "manual:build" says about each page that starts with this text, without the suggestions.
     *
     * @return array<string, list<string>>
     */
    protected function buildWarnings(string $kind): array {
        return array_filter(array_map(
            fn(array $warnings): array => array_values(array_map(
                fn(string $warning): string => (string) preg_replace(['/^' . $kind . '(?: in line \d+)?: /', '/\. Did you mean ".*"\?$/'], '', $warning),
                array_filter($warnings, fn(string $warning): bool => preg_match('/^' . $kind . '(?: in line \d+)?: /', $warning) === 1),
            )),
            app(ManualRepository::class)->build()['warnings'],
        ));
    }

    protected function readDoc(string $relativePath): string {
        return $this->files->get($this->docsPath . '/' . ltrim($relativePath, '/'));
    }

    protected function useManualSourcePath(string $configuredPath): void {
        if (isset($this->docsPath) && $this->files->isDirectory($this->docsPath)) {
            $this->files->deleteDirectory($this->docsPath);
        }

        $this->docsPath = $this->resolveConfiguredPath($configuredPath);
        $this->files->ensureDirectoryExists($this->docsPath);

        config()->set('manual.source_path', $configuredPath);
    }

    private function compiledViewsPath(): string {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manual-views-' . getmypid();

        if (! is_dir($path)) {
            mkdir($path, 0755, true);
            register_shutdown_function(fn(): bool => (new Filesystem())->deleteDirectory($path));
        }

        return $path;
    }

    private function createTempDirectory(): string {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manual-docs-' . bin2hex(random_bytes(8));
    }

    private function resolveConfiguredPath(string $configuredPath): string {
        if ($this->isAbsolutePath($configuredPath)) {
            return rtrim($configuredPath, DIRECTORY_SEPARATOR);
        }

        return rtrim(base_path($configuredPath), DIRECTORY_SEPARATOR);
    }

    private function isAbsolutePath(string $path): bool {
        return str_starts_with($path, DIRECTORY_SEPARATOR) || (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }
}
