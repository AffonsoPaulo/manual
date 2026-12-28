<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use AffonsoPaulo\Manual\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MakeDocCommandTest extends TestCase {
    public function test_it_creates_a_new_document_from_a_simple_name(): void {
        $this->artisan('manual:make', ['name' => 'foo'])
            ->expectsOutputToContain('Manual document created')
            ->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/foo.md');

        $this->assertSame("---\n# description: Resumo de uma linha, exibido na página e na busca\n# order: 1\n---\n\n# Foo\n\nEscreva aqui o conteúdo da página.\n", $this->readDoc('foo.md'));
        $this->get('/manual/foo')->assertOk()->assertSee('<h1>Foo</h1>', false);
    }

    public function test_the_options_have_short_names(): void {
        $this->artisan('manual:make guia -t "Meu guia" -d=Resumo -o 3 -k guia.um -s um -D -H')->assertSuccessful();

        $this->assertSame("---\ndescription: Resumo\norder: 3\nslug: um\nkey: guia.um\ndraft: true\nhidden: true\n---\n\n# Meu guia\n\nEscreva aqui o conteúdo da página.\n", $this->readDoc('guia.md'));
        $this->artisan('manual:make guia -s um')->assertFailed();
        $this->artisan('manual:make guia -s um -f')->assertSuccessful();
    }

    public function test_a_new_section_has_its_title_in_every_language(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->artisan('manual:make', ['name' => 'Cartões/Pedir um cartão', '--language' => 'all'])->assertSuccessful();

        foreach (['pt_BR', 'en'] as $language) {
            $this->assertSame("# Cartões\n", $this->readDoc($language . '/cartoes/index.md'));
            $this->assertStringContainsString('# Pedir um cartão', $this->readDoc($language . '/cartoes/pedir-um-cartao.md'));
        }

        // A name may be a number.
        $this->artisan('manual:make', ['name' => '2024 !/Uma página', '--language' => 'all'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/en/2024/index.md');
    }

    public function test_a_section_of_another_language_is_not_replaced_by_an_empty_one(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/emissoes/index.md', "---\nicon: receipt\n---\n# Emissões\n\nIntrodução.");
        $this->artisan('manual:make', ['name' => 'Emissões/Uma página', '--language' => 'all'])->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/en/emissoes/uma-pagina.md');
        $this->assertFileDoesNotExist($this->docsPath . '/en/emissoes/index.md');
        $this->assertStringContainsString('Introdução.', $this->readDoc('pt_BR/emissoes/index.md'));
    }

    public function test_a_space_may_come_before_the_value(): void {
        $this->artisan('manual:make guia --title "Meu guia" --order 3')->assertSuccessful();

        $this->assertStringContainsString('order: 3', $this->readDoc('guia.md'));
        $this->assertStringContainsString('# Meu guia', $this->readDoc('guia.md'));
    }

    public function test_it_creates_the_page_in_every_language(): void {
        config()->set('manual.languages', ['pt_BR', 'en', 'es']);
        $this->writeDoc('es/1.notas/2.emitir.md', "# Emitir\n");

        $this->artisan('manual:make', ['name' => 'notas/emitir', '--language' => 'all', '--key' => 'emitir'])
            ->expectsOutputToContain('already exists')
            ->assertSuccessful();

        $this->assertSame("# Emitir\n", $this->readDoc('es/1.notas/2.emitir.md'));
        $this->assertStringContainsString('key: emitir', $this->readDoc('pt_BR/1.notas/2.emitir.md'));
        $this->assertStringContainsString('key: emitir', $this->readDoc('en/1.notas/2.emitir.md'));

        $this->artisan('manual:make', ['name' => 'notas/emitir', '--language' => '*'])->assertFailed();
        $this->artisan('manual:make', ['name' => 'outra', '-l' => '*'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/es/outra.md');
    }

    public function test_it_creates_a_nested_document_and_accepts_the_md_extension(): void {
        $this->artisan('manual:make', ['name' => 'guides/install.md'])
            ->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/guides/install.md');
    }

    public function test_it_derives_the_section_title_for_nested_index_documents(): void {
        $this->artisan('manual:make', ['name' => 'guides/index'])
            ->assertSuccessful();

        $parsed = app(FrontMatterParser::class)->parse($this->readDoc('guides/index.md'), 'guides/index.md');

        $this->assertStringContainsString('# Guides', $parsed->body);
    }

    public function test_it_serializes_supported_front_matter_options_safely(): void {
        $this->artisan('manual:make', [
            'name' => 'guides/safe',
            '--title' => 'Safe "Guide": Intro',
            '--url' => 'guides/custom-safe',
            '--order' => '7',
            '--description' => 'Quotes: "yes", colon: ok',
            '--key' => 'guides.safe',
            '--hidden' => true,
        ])->assertSuccessful();

        $parsed = app(FrontMatterParser::class)->parse($this->readDoc('guides/safe.md'), 'guides/safe.md');

        $this->assertEquals([
            'url' => 'guides/custom-safe',
            'order' => 7,
            'description' => 'Quotes: "yes", colon: ok',
            'key' => 'guides.safe',
            'hidden' => true,
        ], $parsed->attributes);
        $this->assertStringContainsString('# Safe "Guide": Intro', $parsed->body);
    }

    public function test_the_order_may_come_from_php_as_a_number(): void {
        $this->artisan('manual:make', ['name' => 'guides/first', '--order' => 7])->assertSuccessful();

        $this->assertSame(7, app(FrontMatterParser::class)->parse($this->readDoc('guides/first.md'), 'guides/first.md')->attributes['order']);
    }

    public function test_it_refuses_to_overwrite_an_existing_document_without_force(): void {
        $this->writeDoc('guides/existing.md', "# Existing\n");

        $this->artisan('manual:make', ['name' => 'guides/existing'])
            ->expectsOutputToContain('already exists')
            ->assertFailed();

        $this->assertSame("# Existing\n", $this->readDoc('guides/existing.md'));
    }

    public function test_it_overwrites_an_existing_document_with_force(): void {
        $this->writeDoc('guides/existing.md', "# Existing\n");

        $this->artisan('manual:make', [
            'name' => 'guides/existing',
            '--title' => 'Updated',
            '--force' => true,
        ])->assertSuccessful();

        $parsed = app(FrontMatterParser::class)->parse($this->readDoc('guides/existing.md'), 'guides/existing.md');

        $this->assertStringContainsString('# Updated', $parsed->body);
    }

    public function test_it_rejects_path_traversal_inputs(): void {
        $this->artisan('manual:make', ['name' => '../escape'])
            ->expectsOutputToContain('invalid path segment')
            ->assertFailed();

        $this->assertFileDoesNotExist(dirname($this->docsPath) . '/escape.md');
    }

    public function test_it_rejects_absolute_paths(): void {
        $this->artisan('manual:make', ['name' => '/tmp/escape'])
            ->expectsOutputToContain('must be relative to manual.source_path')
            ->assertFailed();

        $this->artisan('manual:make', ['name' => 'C:\\temp\\escape'])
            ->expectsOutputToContain('must be relative to manual.source_path')
            ->assertFailed();
    }

    public function test_it_rejects_invalid_order_values(): void {
        $this->artisan('manual:make', [
            'name' => 'guides/invalid-order',
            '--order' => 'abc',
        ])->expectsOutputToContain('must be an integer')
            ->assertFailed();
    }

    public function test_it_is_also_accessible_via_the_make_namespace_alias(): void {
        $this->artisan('make:manual', ['name' => 'alias-test'])
            ->expectsOutputToContain('Manual document created')
            ->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/alias-test.md');
    }

    public function test_it_rejects_symlink_escape_when_supported_by_the_filesystem(): void {
        $outside = tempnam(sys_get_temp_dir(), 'manual-outside-');

        if ($outside === false) {
            $this->markTestSkipped('Could not allocate a temporary path for the symlink test.');
        }

        @unlink($outside);
        mkdir($outside);

        if (! @symlink($outside, $this->docsPath . '/shared')) {
            $this->files->deleteDirectory($outside);
            $this->markTestSkipped('The filesystem does not allow symlink creation in this environment.');
        }

        try {
            $this->artisan('manual:make', ['name' => 'shared/escape'])
                ->expectsOutputToContain('resolves outside of manual.source_path')
                ->assertFailed();

            $this->assertFileDoesNotExist($outside . '/escape.md');
        } finally {
            @unlink($this->docsPath . '/shared');
            $this->files->deleteDirectory($outside);
        }
    }

    #[DataProvider('titles')]
    public function test_a_title_can_be_used_as_the_name(string $name, string $file, string $title): void {
        $this->artisan('manual:make', ['name' => $name])->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/' . $file);
        $document = app(DocumentScanner::class)->scan()->documentForRelativePath($file);
        $this->assertSame($title, $document?->title);
        $html = (string) $this->get('/manual/' . $document->routePath)->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h1>' . e($title) . '</h1>', $html);
    }

    public function test_a_title_stays_literal_whatever_it_contains(): void {
        foreach (['a \\b `c` [d](e) <f> &amp; ~~g~~ C# #', '# 1', '1. Um', '- Item', '_x_ snake_case __y__', '{{ route(1) }}', 'A | B', '![a](b)', 'https://example.com', 'Fim ##', '---'] as $title) {
            $this->artisan('manual:make', ['name' => 'pagina', '--title' => $title, '--force' => true])->assertSuccessful();

            $this->assertSame($title, app(DocumentScanner::class)->scan()->documentForRelativePath('pagina.md')?->title);
            $html = (string) $this->get('/manual/pagina')->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $title);
            $this->assertStringContainsString('<h1>' . e($title) . '</h1>', $html);
        }
    }

    public static function titles(): iterable {
        yield 'spaces and accents' => ['guias/Emissão de notas', 'guias/emissao-de-notas.md', 'Emissão de notas'];
        yield 'extension' => ['Emissão.md', 'emissao.md', 'Emissão'];
        yield 'markdown characters' => ['Usar *tudo* e __init__', 'usar-tudo-e-init.md', 'Usar *tudo* e __init__'];
        yield 'plain file name' => ['guias/notas', 'guias/notas.md', 'Notas'];
        yield 'acronym' => ['FAQ', 'FAQ.md', 'FAQ'];
        yield 'plural acronym' => ['FAQs', 'FAQs.md', 'FAQs'];
        yield 'lone zero' => ['versao-2-0', 'versao-2-0.md', 'Versao 2 0'];
        yield 'words' => ['primeiros_passos-API', 'primeiros_passos-API.md', 'Primeiros passos API'];
        yield 'only the first letter' => ['contas-a-pagar-no-GitHub', 'contas-a-pagar-no-GitHub.md', 'Contas a pagar no GitHub'];
        yield 'home' => ['index', 'index.md', 'Início'];
    }

    public function test_it_tells_when_the_new_page_does_not_work(): void {
        $this->writeDoc('m.md', "---\nurl: usado\nkey: k\n---\n# M");

        // In alphabetical order, the page that comes first keeps the address.
        foreach (['a', 'z'] as $name) {
            $this->artisan('manual:make', ['name' => $name, '--url' => 'usado'])
                ->expectsOutputToContain('Duplicate manual route')
                ->assertFailed();
            $this->files->delete($this->docsPath . '/' . $name . '.md');

            $this->artisan('manual:make', ['name' => $name, '--key' => 'k'])
                ->expectsOutputToContain('Duplicate manual key')
                ->assertFailed();
            $this->files->delete($this->docsPath . '/' . $name . '.md');
        }
    }

    public function test_a_published_stub_replaces_the_bundled_one(): void {
        $stub = base_path('stubs/manual/make-doc.md');
        $this->files->ensureDirectoryExists(dirname($stub));
        $this->files->put($stub, "# {{ title }}\n\nModelo da empresa.\n");

        try {
            $this->artisan('manual:make', ['name' => 'foo'])->assertSuccessful();
            $this->assertSame("# Foo\n\nModelo da empresa.\n", $this->readDoc('foo.md'));
        } finally {
            $this->files->deleteDirectory(dirname($stub));
        }
    }
}
