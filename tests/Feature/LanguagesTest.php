<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\ManualCache;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Tests\TestCase;

final class LanguagesTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);
        $app['config']->set('manual.languages', ['pt_BR', 'en']);
    }

    protected function setUp(): void {
        parent::setUp();
        $this->writeDoc('pt_BR/index.md', "# Boas-vindas\n\n[Instalar](01-install.md)\n\n> [!NOTE]\n> Texto");
        $this->writeDoc('pt_BR/01-install.md', '# Instalação');
        $this->writeDoc('pt_BR/2024.md', '# Só em português');
        $this->writeDoc('en/index.md', "# Welcome\n\n[Install](install.md)\n\n> [!NOTE]\n> Text");
        $this->writeDoc('en/install.md', '# Installation');
    }

    #[DataProvider('locales')]
    public function test_readers_see_the_language_of_the_application(string $locale, string $title, string $lang, string $note): void {
        app()->setLocale($locale);

        $this->get('/manual')
            ->assertOk()
            ->assertSee($title)
            ->assertSee('lang="' . $lang . '"', false)
            ->assertSee($note . '</p>', false)
            ->assertSee('href="http://localhost/manual/install"', false);
    }

    public static function locales(): iterable {
        yield 'first' => ['pt_BR', 'Boas-vindas', 'pt-BR', 'Nota'];
        yield 'second' => ['en', 'Welcome', 'en', 'Note'];
        yield 'variant' => ['en-GB', 'Welcome', 'en', 'Note'];
        yield 'short' => ['pt', 'Boas-vindas', 'pt-BR', 'Nota'];
        yield 'not listed' => ['fr', 'Boas-vindas', 'pt-BR', 'Nota'];
    }

    public function test_menu_and_search_have_only_the_current_language(): void {
        app()->setLocale('en');

        $this->get('/manual')->assertSee('Installation')->assertDontSee('Instalação')->assertDontSee('Só em português');
        $this->assertSame(
            ['Welcome', 'Installation'],
            array_column($this->getJson('/manual/_manual/search.json')->json('documents'), 'title'),
        );
    }

    public function test_a_page_without_a_translation_is_shown_in_the_language_that_has_it(): void {
        app()->setLocale('en');

        $this->get('/manual/2024')->assertOk()->assertSee('Só em português')->assertSee('lang="pt-BR"', false);
        $this->get('/manual/nada')->assertNotFound()->assertSee('Page not found')->assertSee('Installation');
        $this->assertNull(config('manual.locale'));
    }

    public function test_a_language_without_a_home_page_opens_on_its_first_page(): void {
        app()->setLocale('en');
        $this->files->delete($this->docsPath . '/en/index.md');
        $this->get('/manual')->assertRedirect('/manual/install');

        $this->files->delete($this->docsPath . '/en/install.md');
        $this->get('/manual')->assertOk()->assertSee('Boas-vindas');
    }

    public function test_an_invalid_page_does_not_hide_behind_its_translation(): void {
        app()->setLocale('en');
        $this->writeDoc('en/2024.md', "---\ntitle: [x\n---\n");

        $this->get('/manual/2024')->assertStatus(500)->assertSee('en');
    }

    public function test_images_are_shared_and_can_be_translated(): void {
        $this->writeImage('shared.png');
        $this->writeImage('login.png');
        $this->files->ensureDirectoryExists($this->docsPath . '/en/_images');
        $this->files->put($this->docsPath . '/en/_images/login.png', $this->files->get($this->docsPath . '/_images/login.png') . 'en');
        $this->writeDoc('en/a.md', '![a](@image/shared.png) ![b](@image/login.png) ![c](@image/Login.png) ![d](../../secret.png)');

        $this->get('/manual/_images/shared.png')->assertOk();
        $size = fn(): int => strlen((string) $this->get('/manual/_images/login.png')->assertOk()->streamedContent());
        $portuguese = $size();
        app()->setLocale('en');
        $this->assertSame($portuguese + 2, $size());
        $this->assertSame(['@image/Login.png', '../../secret.png'], app(ManualRepository::class)->build()['missing_images']['a.md']);
    }

    public function test_build_covers_every_language_and_visitors_add_nothing_to_the_cache(): void {
        $this->writeDoc('solta.md', '# Solta');

        $this->artisan('manual:build')
            ->expectsOutputToContain('Manual build complete: 3 documents')
            ->expectsOutputToContain('Manual build complete: 2 documents')
            ->expectsOutputToContain('Not translated to "en": pt_BR/2024.md')
            ->expectsOutputToContain('outside the folders of the languages are ignored')
            ->assertSuccessful();

        $entries = app(ManualCache::class)->trackedKeys();

        foreach (['en', 'pt_BR', 'x1', 'x2', '../en'] as $locale) {
            app('translator')->setLocale('en');
            config()->set('app.locale', $locale);
            $this->get('/manual')->assertOk();
            $this->get('/manual/2024')->assertOk();
        }

        $this->assertSame($entries, app(ManualCache::class)->trackedKeys());

        $this->writeDoc('en/quebrada.md', "---\ntitle: [x\n---\n");
        $this->artisan('manual:build')->expectsOutputToContain('quebrada.md')->assertFailed();
    }

    public function test_the_edit_link_includes_the_folder_of_the_language(): void {
        config()->set('manual.edit_url', 'https://git.test/{path}');

        $this->get('/manual/install')->assertSee('https://git.test/pt_BR/01-install.md');
    }

    public function test_init_creates_the_first_pages_in_every_language(): void {
        $this->files->deleteDirectory($this->docsPath, preserve: true);

        $this->artisan('manual:init')->expectsOutputToContain('created en/guia/index.md')->assertSuccessful();
        $this->artisan('manual:build')->doesntExpectOutputToContain('Not translated')->doesntExpectOutputToContain('Broken link')->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/pt_BR/guia/index.md');
        $this->assertStringContainsString('(guia/como-escrever.md)', $this->readDoc('en/index.md'));
        $this->assertDirectoryExists($this->docsPath . '/_images');
        $this->assertDirectoryDoesNotExist($this->docsPath . '/en/_images');

        app()->setLocale('en');
        $this->artisan('manual:init', ['--reference' => true])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/en/organize/languages.md');
        $this->assertStringContainsString('# Vários idiomas', $this->readDoc('pt_BR/organize/languages.md'));
        $this->artisan('manual:build')->doesntExpectOutputToContain('Broken link')->assertSuccessful();
    }

    public function test_make_chooses_the_language(): void {
        $this->artisan('manual:make', ['name' => 'nova'])->assertSuccessful();
        $this->artisan('manual:make', ['name' => 'new', '--language' => 'en'])->assertSuccessful();
        $this->artisan('manual:make', ['name' => 'x', '--language' => '../en'])->expectsOutputToContain('not in manual.languages')->assertFailed();

        $this->assertStringContainsString('Escreva aqui', $this->readDoc('pt_BR/nova.md'));
        $this->assertStringContainsString('Write the content', $this->readDoc('en/new.md'));
    }

    public function test_the_empty_screen_shows_the_folder_of_the_language(): void {
        $this->files->deleteDirectory($this->docsPath, preserve: true);

        $this->get('/manual')->assertNotFound()->assertSee('/pt_BR</code>', false);
    }

    public function test_languages_follow_iso_15897(): void {
        config()->set('manual.languages', ['PT-br' => 'Brasil', 'en', 'en-gb', 'zh_hant_tw', 'es-419']);

        $this->assertSame(['pt_BR', 'en', 'en_GB', 'zh_Hant_TW', 'es_419'], ManualLanguages::all());
        $this->get('/manual')->assertOk()->assertSee('Boas-vindas')->assertSee('?manual_language=pt_BR', false);
        $this->artisan('manual:make', ['name' => 'nova', '--language' => 'pt-br'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/pt_BR/nova.md');
    }

    public function test_build_warns_about_folders_with_another_spelling(): void {
        config()->set('manual.languages', ['pt_BR', 'es_MX']);
        $this->writeDoc('es-mx/index.md', '# Hola');

        $this->artisan('manual:build')->expectsOutputToContain('Rename the folder "es-mx" to "es_MX"')->assertSuccessful();
    }

    public function test_links_lead_to_pages_that_are_not_translated(): void {
        app()->setLocale('en');
        $this->writeDoc('pt_BR/guia/index.md', '# Guia');
        $this->writeDoc('pt_BR/guia/notas.md', "---\nkey: notas\n---\n# Notas\n\n## Como emitir");
        $this->writeDoc('en/links.md', '# Links' . "\n\n" . implode("\n\n", [
            '[a](guia/notas.md#como-emitir)', '[b](guia/)', "[c]({{ doc('notas') }})", "[d]({{ doc_public('guia/notas') }})", '[e](guia/notas.md#nada)', '[f](nada.md)', '[g](install.md)',
        ]));

        $this->get('/manual/links')
            ->assertOk()
            ->assertSee('href="http://localhost/manual/guia/notas#como-emitir">a<', false)
            ->assertSee('href="http://localhost/manual/guia">b<', false)
            ->assertSee('href="http://localhost/manual/guia/notas">c<', false)
            ->assertSee('href="http://localhost/manual/guia/notas">d<', false)
            ->assertSee('data-broken-link="">f<', false)
            ->assertSee('href="http://localhost/manual/install">g<', false)
            ->assertDontSee('Guia</a>', false);
        $this->get('/manual/guia/notas')->assertOk()->assertSee('lang="pt-BR"', false);

        $build = app(ManualRepository::class)->build();
        $this->assertSame(['links.md' => ['guia/notas.md#nada', 'nada.md']], $build['broken_links']);
        $this->assertSame(3, $build['documents']);
        $this->assertSame([], $build['errors']);
    }

    public function test_links_follow_changes_in_the_other_languages(): void {
        app()->setLocale('en');
        $this->writeDoc('en/links.md', '[a](nova.md) [b](2024.md)');
        $this->get('/manual/links')->assertSee('data-broken-link="">a<', false);

        $this->writeDoc('pt_BR/nova.md', '# Nova');
        $this->get('/manual/links')->assertSee('href="http://localhost/manual/nova">a<', false);

        // Translated with another file name and the same address.
        $this->writeDoc('en/new.md', "---\nurl: nova\n---\n# New");
        $this->get('/manual/links')->assertSee('href="http://localhost/manual/nova">a<', false);

        // An invalid translation shows its error instead of the page of another language.
        $this->writeDoc('en/2024.md', "---\ntitle: [x\n---\n");
        $this->get('/manual/links')->assertSee('data-broken-link="">b<', false);
    }
}
