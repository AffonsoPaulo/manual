<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\NumberedName;
use ServeraCloud\Manual\Tests\TestCase;

final class NumberedNamesTest extends TestCase {
    #[DataProvider('names')]
    public function test_only_two_digits_before_a_word_are_a_position(string $name, ?int $position, string $without): void {
        $this->assertSame($position, NumberedName::position($name));
        $this->assertSame($without, NumberedName::without($name));
    }

    public static function names(): iterable {
        yield ['01-first-steps', 1, 'first-steps'];
        yield ['10_guides', 10, 'guides'];
        yield ['03 Ação', 3, 'Ação'];
        yield ['04. Título', 4, 'Título'];
        yield ['05 - Fim', 5, 'Fim'];
        yield ['2024-report', null, '2024-report'];
        yield ['404-error', null, '404-error'];
        yield ['2-factor', null, '2-factor'];
        yield ['25-12-party', null, '25-12-party'];
        yield ['12.x-upgrade', null, '12.x-upgrade'];
        yield ['01', null, '01'];
        yield ['01-', null, '01-'];
    }

    public function test_the_number_orders_the_menu_and_stays_out_of_addresses(): void {
        $this->writeDoc('index.md', "# Home\n\n[Zebra](01-guides/01-zebra.md#fim)");
        $this->writeDoc('02-about.md', '');
        $this->writeDoc('01-guides/02-apple.md', 'Texto');
        $this->writeDoc('01-guides/01-zebra.md', "# Zebra\n\n## Fim");
        $this->writeDoc('01-guides/first.md', "---\norder: 0\n---\n# First");
        $this->writeDoc('03-end/index.md', '');
        $this->writeDoc('00-start.md', "---\nslug: 00-start\n---\n# Start");

        $manifest = app(DocumentScanner::class)->scan();

        $this->assertSame(
            ['', '00-start', 'guides/first', 'guides/zebra', 'guides/apple', 'about', 'end'],
            array_map(fn(DocumentDescriptor $document): string => $document->routePath, $manifest->visibleDocuments),
        );
        $this->assertSame('Apple', $manifest->documentForRoute('guides/apple')->title);
        $this->assertSame('End', $manifest->documentForRoute('end')->title);
        $this->assertSame([], app(ManualRepository::class)->build()['broken_links']);

        $this->get('/manual')->assertSee('/manual/guides/zebra#fim"', false);
        $this->get('/manual/guides/apple')->assertOk()->assertSee('Guides')->assertDontSee('01 Guides');
        $this->get('/manual/01-guides/02-apple')->assertNotFound();
    }

    public function test_links_survive_a_new_order(): void {
        $this->writeDoc('index.md', '[a](guides/intro.md) [b](01-guides/05-intro.md) [c](guides/intro) [d](guides/) [e](guides/ação.md) [f](guides/other.md)');
        $this->writeDoc('02-guides/index.md', '# Guides');
        $this->writeDoc('02-guides/01-intro.md', '# Intro');
        $this->writeDoc('02-guides/02-ação.md', '# Ação');

        $this->assertSame(['index.md' => ['guides/other.md']], app(ManualRepository::class)->build()['broken_links']);
        $this->assertSame(3, substr_count(app(ManualRepository::class)->page('')->html, '/manual/guides/intro"'));
    }

    public function test_two_numbered_files_with_the_same_name_are_reported(): void {
        $this->writeDoc('01-a.md', '# A');
        $this->writeDoc('02-a.md', '# B');

        $this->artisan('manual:build')
            ->expectsOutputToContain('Duplicate manual route "a" for "01-a.md" and "02-a.md".')
            ->assertFailed();
    }

    public function test_make_uses_the_numbered_folder_that_exists(): void {
        $this->writeDoc('01-guides/03-api/index.md', '# API');

        $this->artisan('manual:make', ['name' => 'guides/api/04 Códigos de erro'])
            ->expectsOutputToContain('/manual/guides/api/codigos-de-erro')
            ->assertSuccessful();

        $this->assertStringContainsString("\n# Códigos de erro\n", $this->readDoc('01-guides/03-api/04-codigos-de-erro.md'));
        $this->assertDirectoryDoesNotExist($this->docsPath . '/guides');

        $this->artisan('manual:make', ['name' => 'other/page'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/other/page.md');
    }
}
