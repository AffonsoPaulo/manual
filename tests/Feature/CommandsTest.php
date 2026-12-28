<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\ManualCache;
use AffonsoPaulo\Manual\Tests\TestCase;

final class CommandsTest extends TestCase {
    public function test_build_command_warms_page_and_search_cache(): void {
        $this->writeDoc('index.md', "# Home\n\nBem-vindo.");
        $this->writeDoc('guide/install.md', "# Install\n\nConteúdo.");

        $this->artisan('manual:build')
            ->expectsOutputToContain('Manual build complete')
            ->assertSuccessful();

        $trackedKeys = app(ManualCache::class)->trackedKeys();

        $this->assertCount(2, array_filter($trackedKeys, fn(string $key): bool => str_starts_with($key, 'manual:page:')));

        // Opening the pages finds everything ready.
        $this->get('/manual')->assertOk();
        $this->get('/manual/guide/install')->assertOk();
        $this->getJson('/manual/_manual/search.json')->assertOk();
        $this->assertSame($trackedKeys, app(ManualCache::class)->trackedKeys());
    }

    public function test_build_command_tells_when_there_is_nothing_to_build(): void {
        config()->set('manual.source_path', $this->docsPath . '/nada');

        $this->artisan('manual:build')->expectsOutputToContain('No documents found in')->assertSuccessful();
    }

    public function test_build_command_does_not_count_pages_when_the_cache_is_off(): void {
        config()->set('manual.cache_ttl', 0);
        $this->writeDoc('index.md', '# Home');

        $this->artisan('manual:build')->expectsOutputToContain('0 cached pages')->assertSuccessful();
    }

    public function test_clear_command_removes_cache_entries(): void {
        $this->writeDoc('index.md', "# Home\n\nBem-vindo.");

        $this->artisan('manual:build')->assertSuccessful();
        $this->assertNotEmpty(app(ManualCache::class)->trackedKeys());

        $this->artisan('manual:clear')
            ->expectsOutputToContain('Manual cache cleared')
            ->assertSuccessful();

        $this->assertSame([], app(ManualCache::class)->trackedKeys());
    }
}
