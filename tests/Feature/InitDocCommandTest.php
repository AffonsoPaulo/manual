<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

final class InitDocCommandTest extends TestCase {
    public function test_it_creates_the_default_manual_scaffold_in_an_absolute_source_path(): void {
        $this->artisan('manual:init')
            ->expectsOutputToContain('Manual scaffold complete')
            ->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/index.md');
        $this->assertFileExists($this->docsPath . '/guia/index.md');
        $this->assertFileExists($this->docsPath . '/guia/como-escrever.md');
        $this->assertDirectoryExists($this->docsPath . '/_images');
    }

    public function test_it_creates_the_default_manual_scaffold_in_a_relative_source_path(): void {
        $relativePath = 'docs/manual-' . uniqid();
        $this->useManualSourcePath($relativePath);

        try {
            $this->artisan('manual:init')
                ->expectsOutputToContain('Manual scaffold complete')
                ->assertSuccessful();

            $this->assertFileExists($this->docsPath . '/index.md');
            $this->assertFileExists($this->docsPath . '/guia/como-escrever.md');
        } finally {
            $this->files->deleteDirectory($this->docsPath);
        }
    }

    public function test_it_skips_existing_files_and_only_overwrites_known_targets_with_force(): void {
        $this->writeDoc('index.md', "# Custom Home\n");
        $this->writeDoc('custom.md', "# Keep Me\n");

        $this->artisan('manual:init')
            ->expectsOutputToContain('skipped')
            ->assertSuccessful();

        $this->assertStringContainsString('Custom Home', $this->readDoc('index.md'));
        $this->assertSame("# Keep Me\n", $this->readDoc('custom.md'));

        $this->artisan('manual:init', ['--force' => true])
            ->expectsOutputToContain('overwritten')
            ->assertSuccessful();

        $this->assertStringNotContainsString('Custom Home', $this->readDoc('index.md'));
        $this->assertSame("# Keep Me\n", $this->readDoc('custom.md'));
    }

    public function test_it_explains_when_the_folder_cannot_be_created(): void {
        $this->files->put($this->docsPath . '/arquivo', '');
        config()->set('manual.source_path', $this->docsPath . '/arquivo');

        $this->artisan('manual:init')->expectsOutputToContain('could not be created')->assertFailed();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    #[DataProvider('scaffolds')]
    public function test_every_scaffold_builds_without_broken_links(string $locale, array $options, string $page): void {
        config()->set('manual.locale', $locale);

        $this->artisan('manual:init', $options)->expectsOutputToContain('/manual')->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/' . $page);
        $this->assertSame([], app(ManualRepository::class)->build()['broken_links']);
        $this->artisan('manual:build')->expectsOutputToContain('Manual build complete')->assertSuccessful();
    }

    public static function scaffolds(): iterable {
        yield 'portuguese' => ['pt_BR', [], 'guia/como-escrever.md'];
        yield 'english' => ['en', [], 'guide/writing-pages.md'];
        yield 'language without a starter' => ['fr', [], 'guide/writing-pages.md'];
        yield 'reference' => ['pt_BR', ['--reference' => true], 'customizing/appearance.md'];
    }
}
