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
    public function test_only_a_number_and_a_dot_before_a_word_are_a_position(string $name, ?int $position, string $without): void {
        $this->assertSame($position, NumberedName::position($name));
        $this->assertSame($without, NumberedName::without($name));
    }

    public static function names(): iterable {
        yield ['1.first-steps', 1, 'first-steps'];
        yield ['01.first-steps', 1, 'first-steps'];
        yield ['150.guides', 150, 'guides'];
        yield ['3.Ação', 3, 'Ação'];
        yield ['4. Título', 4, 'Título'];
        yield ['5.xml', 5, 'xml'];
        yield ['01-first-steps', null, '01-first-steps'];
        yield ['2024-report', null, '2024-report'];
        yield ['404-error', null, '404-error'];
        yield ['2.0-changes', null, '2.0-changes'];
        yield ['12.x-upgrade', null, '12.x-upgrade'];
        yield ['1.', null, '1.'];
        yield ['1.-', null, '1.-'];
    }

    public function test_the_number_orders_the_menu_and_stays_out_of_addresses(): void {
        $this->writeDoc('index.md', "# Home\n\n[Zebra](1.guides/1.zebra.md#fim)");
        $this->writeDoc('2.about.md', '');
        $this->writeDoc('1.guides/2.apple.md', 'Texto');
        $this->writeDoc('1.guides/1.zebra.md', "# Zebra\n\n## Fim");
        $this->writeDoc('1.guides/first.md', "---\norder: 0\n---\n# First");
        $this->writeDoc('3.end/index.md', '');
        $this->writeDoc('0.start.md', "---\nslug: 00-start\n---\n# Start");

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
        $this->get('/manual/1.guides/2.apple')->assertNotFound();
    }

    public function test_links_survive_a_new_order(): void {
        $this->writeDoc('index.md', '[a](guides/intro.md) [b](1.guides/5.intro.md) [c](guides/intro) [d](guides/) [e](guides/ação.md) [f](guides/other.md)');
        $this->writeDoc('2.guides/index.md', '# Guides');
        $this->writeDoc('2.guides/1.intro.md', '# Intro');
        $this->writeDoc('2.guides/2.ação.md', '# Ação');

        $this->assertSame(['index.md' => ['guides/other.md']], app(ManualRepository::class)->build()['broken_links']);
        $this->assertSame(3, substr_count(app(ManualRepository::class)->page('')->html, '/manual/guides/intro"'));
    }

    public function test_two_numbered_files_with_the_same_name_are_reported(): void {
        $this->writeDoc('1.a.md', '# A');
        $this->writeDoc('2.a.md', '# B');

        $this->artisan('manual:build')
            ->expectsOutputToContain('Duplicate manual route "a" for "1.a.md" and "2.a.md".')
            ->assertFailed();
    }

    public function test_make_uses_the_numbered_folder_that_exists(): void {
        $this->writeDoc('1.guides/3.api/index.md', '# API');

        $this->artisan('manual:make', ['name' => 'guides/api/4. Códigos de erro'])
            ->expectsOutputToContain('/manual/guides/api/codigos-de-erro')
            ->assertSuccessful();

        $this->assertStringContainsString("\n# Códigos de erro\n", $this->readDoc('1.guides/3.api/4.codigos-de-erro.md'));
        $this->artisan('manual:make', ['name' => 'guides/2.intro'])->expectsOutputToContain('/manual/guides/intro')->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/1.guides/2.intro.md');
        $this->assertDirectoryDoesNotExist($this->docsPath . '/guides');

        $this->artisan('manual:make', ['name' => 'other/page'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/other/page.md');
    }
}
