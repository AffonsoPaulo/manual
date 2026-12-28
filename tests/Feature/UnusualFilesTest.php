<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Normalizer;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\ManualCache;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

final class UnusualFilesTest extends TestCase {
    public function test_a_file_too_long_does_not_take_the_manual_down(): void {
        $this->writeDoc('a.md', '# Página A');
        $this->writeDoc('longa.md', '# Longa' . str_repeat("\n\ntexto", 150_000));
        $this->writeDoc('densa.md', str_repeat('*a **b** c* ', 20_000));

        $this->get('/manual/a')->assertOk();
        $this->get('/manual/longa')->assertServerError();
        $this->get('/manual/densa')->assertServerError();
    }

    public function test_a_link_to_a_file_outside_the_manual_is_not_a_page(): void {
        $outside = $this->docsPath . '-segredo.md';
        file_put_contents($outside, '# Segredo');
        $this->writeDoc('a.md', '# Página A');

        try {
            if (! @symlink($outside, $this->docsPath . '/fora.md') || ! @symlink($this->docsPath . '/a.md', $this->docsPath . '/dentro.md')) {
                $this->markTestSkipped('This system does not allow symbolic links.');
            }

            $this->get('/manual/fora')->assertServerError()->assertDontSee('Segredo');
            $this->get('/manual/dentro')->assertOk()->assertSee('Página A');
            $this->getJson('/manual/_manual/search.json')->assertDontSee('Segredo');

            config()->set('manual.languages', ['pt_BR']);
            mkdir($outside . '.d');
            file_put_contents($outside . '.d/index.md', '# Segredo');
            symlink($outside . '.d', $this->docsPath . '/pt_BR');
            $this->get('/manual')->assertDontSee('Segredo');
        } finally {
            unlink($outside);
            @unlink($outside . '.d/index.md');
            @rmdir($outside . '.d');
        }
    }

    public function test_files_named_with_a_number_are_different_pages(): void {
        $this->writeDoc('index.md', "# Início\n\n[401](erros/401.md)");
        $this->writeDoc('erros/404.md', "---\nmiddleware: can:nada\n---\n# Não encontrada");
        $this->writeDoc('erros/500.md', '# Falha interna');

        $this->get('/manual/erros/500')->assertOk()->assertSee('Falha interna');
        $this->get('/manual/erros/404')->assertForbidden();
        $this->assertSame(['index.md' => ['erros/401.md']], app(ManualRepository::class)->build()['broken_links']);
    }

    public function test_an_empty_source_path_is_the_default_folder(): void {
        foreach ([null, '', '  '] as $empty) {
            config()->set('manual.source_path', $empty);
            $this->assertSame(base_path('docs/manual'), app()->build(ManualPathResolver::class)->rootPath());
        }

        $this->get('/manual')->assertNotFound();
    }

    public function test_a_network_folder_can_be_written_with_slashes(): void {
        config()->set('manual.source_path', '//servidor/docs');

        $this->assertSame('//servidor/docs', app()->build(ManualPathResolver::class)->rootPath());
    }

    public function test_links_without_an_address_are_left_out(): void {
        $this->writeDoc('index.md', '# Início');
        config()->set('manual.links', ['Suporte' => null, 'Vazio' => '', 'Painel' => '/painel']);

        $this->get('/manual')->assertOk()->assertSee('Painel')->assertDontSee('Suporte')->assertDontSee('Vazio');
    }

    public function test_a_link_without_text_to_a_page_not_translated_has_its_title(): void {
        config()->set('manual.languages', ['pt_BR', 'es']);
        $this->writeDoc('pt_BR/index.md', "# Início\n\n[](guia.md)");
        $this->writeDoc('es/guia.md', "# Guía rápida\n");

        $this->get('/manual')->assertOk()->assertSee('>Guía rápida</a>', false);
    }

    public function test_links_check_the_same_translation_that_opens(): void {
        config()->set('manual.languages', ['pt_BR', 'fr', 'de']);
        $this->writeDoc('pt_BR/index.md', "# Início\n\n[Preço](so.md#prix)");
        $this->writeDoc('fr/so.md', "# Seul\n\n## Prix");
        $this->writeDoc('de/so.md', "# Nur\n\n## Preise");

        $this->get('/manual/so')->assertOk()->assertSee('Prix');
        $this->assertSame([], app(ManualRepository::class)->build()['broken_links']);
    }

    public function test_addresses_of_files_are_reserved(): void {
        $this->writeImage('i.png');
        $this->writeDoc('a.md', "---\nurl: _images/i.png\n---\n# A");
        $this->writeDoc('b.md', "---\nurl: _manual/assets/ui.js\n---\n# B");
        $this->writeDoc('c.md', "---\nurl: _images/sobre\n---\n# C");

        $errors = app(ManualRepository::class)->build()['errors'];
        $this->assertSame(['a.md', 'b.md'], array_column($errors, 'relativePath'));
        $this->get('/manual/_images/sobre')->assertOk();
    }

    public function test_markdown_files_among_the_images_are_not_pages(): void {
        $this->writeDoc('index.md', '# Início');
        $this->writeDoc('_images/README.md', '# Créditos das fotos');

        $this->assertSame(1, app(ManualRepository::class)->build()['documents']);
    }

    public function test_accents_in_two_characters_open_with_the_usual_address(): void {
        $this->writeDoc((string) Normalizer::normalize('emissão.md', Normalizer::FORM_D), '# Emissão');

        $this->get('/manual/' . rawurlencode('emissão'))->assertOk();
        $this->get('/manual/' . rawurlencode((string) Normalizer::normalize('emissão', Normalizer::FORM_D)))->assertOk();
    }

    public function test_a_name_that_is_not_utf8_is_an_error_of_that_file_only(): void {
        $this->writeDoc('index.md', '# Início');

        if (@file_put_contents($this->docsPath . "/a\xE7\xE3o.md", '# X') === false || scandir($this->docsPath) === false || app(DocumentScanner::class)->scan()->errors === []) {
            $this->markTestSkipped('The system does not accept this name.');
        }

        $this->getJson('/manual/_manual/search.json')->assertOk()->assertJsonCount(1, 'documents');
    }

    public function test_a_folder_without_permission_only_closes_itself(): void {
        $this->writeDoc('index.md', '# Início');
        $this->writeDoc('fechada/a.md', '# A');
        chmod($this->docsPath . '/fechada', 0);

        try {
            if (is_readable($this->docsPath . '/fechada')) {
                $this->markTestSkipped('The system ignores this permission.');
            }

            $this->get('/manual')->assertOk();
            $this->assertStringContainsString('fechada', app(ManualRepository::class)->build()['errors'][0]->message);
        } finally {
            chmod($this->docsPath . '/fechada', 0755);
        }
    }

    public function test_build_prepares_what_a_visitor_sees(): void {
        config()->set('manual.languages', ['pt_BR', 'es']);
        $this->writeDoc('pt_BR/index.md', "# Início\n\n[](interna.md)");
        $this->writeDoc('pt_BR/interna.md', "---\nmiddleware: can:nada\n---\n# Interna");
        $this->writeDoc('es/otra.md', "---\nmiddleware: can:nada\n---\n# Otra");
        touch($this->docsPath . '/pt_BR/index.md', time() - 60);
        touch($this->docsPath . '/pt_BR/interna.md', time() - 60);
        touch($this->docsPath . '/es/otra.md', time() - 60);

        $this->artisan('manual:build')->assertSuccessful();
        $prepared = app(ManualCache::class)->trackedKeys();
        $this->get('/manual')->assertOk()->assertDontSee('Interna');

        $this->assertSame([], array_filter(
            array_diff(app(ManualCache::class)->trackedKeys(), $prepared),
            fn(string $key): bool => str_starts_with($key, 'manual:page:'),
        ));
    }

    public function test_build_waits_for_files_that_have_just_been_saved(): void {
        $this->writeDoc('index.md', '# Início');
        app(ManualRepository::class)->build();
        Sleep::assertSleptTimes(1);

        touch($this->docsPath . '/index.md', time() - 60);
        app(ManualRepository::class)->build();
        Sleep::assertSleptTimes(1);
    }

    public function test_saving_in_the_cache_waits_for_the_other_request(): void {
        $store = Cache::store('array')->getStore();
        $this->assertInstanceOf(LockProvider::class, $store);
        $cache = app(ManualCache::class);
        $held = false;

        $cache->remember('manual:a', fn(): int => 1);
        $lock = $store->lock('manual:registry:' . sha1((string) config('app.key')) . ':lock', 5);
        $held = $lock->get();
        $lock->release();
        $cache->remember('manual:b', fn(): int => 2);

        $this->assertTrue($held, 'The lock is free after each use.');
        $this->assertSame(2, $cache->clear());
    }

    public function test_the_language_chosen_by_a_middleware_does_not_leak(): void {
        app('router')->aliasMiddleware('ingles', SpeaksEnglish::class);
        $this->writeDoc('index.md', '# Início');
        $this->writeDoc('b.md', "---\nmiddleware: ingles\n---\n# B");

        $this->get('/manual')->assertOk()->assertSee('lang="pt-BR"', false);
    }
}

final class SpeaksEnglish {
    public function handle(mixed $request, \Closure $next): mixed {
        app()->setLocale('en');

        return $next($request);
    }
}
