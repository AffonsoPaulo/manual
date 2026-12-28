<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use ServeraCloud\Manual\Services\ManualCache;
use ServeraCloud\Manual\Support\ManualLanguages;
use ServeraCloud\Manual\Tests\TestCase;

final class LanguageSwitcherTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# Boas-vindas');
        $this->writeDoc('pt_BR/instalação #1.md', '# Instalação');
        $this->writeDoc('pt_BR/so-aqui.md', "# Só em português\n\n![a](@image/a.png?v=2#x)");
        $this->writeDoc('en/index.md', '# Welcome');
        $this->writeDoc('en/instalação #1.md', '# Installation');
        $this->writeImage('a.png');
        $this->files->ensureDirectoryExists($this->docsPath . '/en/_images');
        $this->files->put($this->docsPath . '/en/_images/a.png', $this->files->get($this->docsPath . '/_images/a.png') . 'en');
    }

    public function test_the_choice_applies_to_pages_search_and_images(): void {
        $this->get('/manual')
            ->assertSee('Boas-vindas')
            ->assertSee('href="?manual_language=en"', false)
            ->assertSee('>English</a>', false)
            ->assertSee('lang="pt-BR" rel="nofollow"  aria-current="true" >Português<svg', false);

        $response = $this->get('/manual?manual_language=en')->assertRedirect('/manual')->assertCookie('manual_language', 'en');
        $cookie = $response->getCookie('manual_language');
        $this->assertTrue($cookie->isHttpOnly());

        $this->withCookie('manual_language', 'en');
        $this->get('/manual')->assertOk()->assertSee('Welcome')->assertSee('lang="en"', false)->assertSee('Change language');
        $this->assertSame('Welcome', $this->getJsonWithCookies('/manual/_manual/search.json')->json('documents.0.title'));
        $this->assertStringEndsWith('en', $this->get('/manual/_images/a.png')->streamedContent());
        $this->assertNull(config('manual.locale'));
    }

    public function test_the_choice_comes_before_the_application_and_the_configured_locale(): void {
        config()->set('manual.locale', 'pt_BR');

        $this->withCookie('manual_language', 'en')->get('/manual')->assertSee('Welcome');
    }

    public function test_changing_the_language_stays_on_the_page_when_it_is_translated(): void {
        $page = '/manual/instala%C3%A7%C3%A3o%20%231';

        $this->get($page . '?manual_language=en')->assertRedirect($page);
        $this->withCookie('manual_language', 'en')->get($page)->assertOk()->assertSee('Installation');
        $this->get('/manual/so-aqui?manual_language=en')->assertRedirect('/manual');
        $this->get('/manual/nada?manual_language=pt_BR')->assertRedirect('/manual');

        $this->writeDoc('en/so-aqui.md', "---\ntitle: [x\n---\n");
        $this->get('/manual/so-aqui?manual_language=en')->assertRedirect('/manual/so-aqui');
    }

    public function test_a_page_shown_in_another_language_brings_its_own_search_and_images(): void {
        $this->withCookie('manual_language', 'en');

        $this->get('/manual/so-aqui')
            ->assertOk()
            ->assertSee('search.json?manual_language=pt_BR"', false)
            ->assertSee('_images/a.png?manual_language=pt_BR&amp;v=2#x"', false);
        $this->assertSame('Boas-vindas', $this->getJsonWithCookies('/manual/_manual/search.json?manual_language=pt_BR')->json('documents.0.title'));
        $this->assertStringEndsNotWith('en', $this->get('/manual/_images/a.png?manual_language=pt_BR&v=2')->assertCookieMissing('manual_language')->streamedContent());
    }

    public function test_values_out_of_the_list_change_nothing(): void {
        $this->artisan('manual:build')->assertSuccessful();
        $entries = app(ManualCache::class)->trackedKeys();

        foreach (['manual_language=fr', 'manual_language=../en', 'manual_language=EN', 'manual_language[]=en', 'manual_language='] as $query) {
            $this->get('/manual?' . $query)->assertOk()->assertSee('Boas-vindas')->assertCookieMissing('manual_language');
            $this->getJson('/manual/_manual/search.json?' . $query)->assertOk();
        }

        $this->withCookie('manual_language', '../en')->get('/manual')->assertOk()->assertSee('Boas-vindas');
        $this->assertSame($entries, app(ManualCache::class)->trackedKeys());
    }

    public function test_turned_off_it_follows_only_the_application(): void {
        config()->set('manual.language_switcher', false);
        $this->withCookie('manual_language', 'en');

        $this->get('/manual')->assertSee('Boas-vindas')->assertDontSee('data-language-switcher', false);
        $this->get('/manual?manual_language=en')->assertOk()->assertSee('Boas-vindas')->assertCookieMissing('manual_language');
        $this->assertSame('Boas-vindas', $this->getJsonWithCookies('/manual/_manual/search.json')->json('documents.0.title'));

        app()->setLocale('en');
        $this->get('/manual')->assertSee('Welcome');
    }

    public function test_a_single_language_has_no_menu(): void {
        config()->set('manual.languages', ['en']);
        $this->get('/manual')->assertSee('Welcome')->assertDontSee('data-language-switcher', false);

        config()->set('manual.languages', []);
        $this->writeDoc('index.md', '# Raiz');
        $this->get('/manual')->assertSee('Raiz')->assertDontSee('manual_language', false);
        $this->get('/manual?manual_language=en')->assertOk()->assertSee('Raiz');
    }

    public function test_the_names_can_be_chosen(): void {
        config()->set('manual.languages', ['pt_BR' => 'Brasil <3', 'en' => 'International']);

        $this->assertSame(['pt_BR', 'en'], ManualLanguages::all());
        $this->get('/manual')->assertSee('Boas-vindas')->assertSee('>Brasil &lt;3<svg', false)->assertSee('>International</a>', false);
    }

    public function test_languages_appear_by_their_own_names(): void {
        $intl = extension_loaded('intl');

        foreach ([
            [['pt_BR', 'en_GB'], ['Português', 'English']],
            [['es', 'ja', 'xx'], $intl ? ['Español', '日本語', 'xx'] : ['es', 'ja', 'xx']],
            [['pt_BR', 'pt_PT', 'en'], $intl ? ['Português (Brasil)', 'Português (Portugal)', 'English'] : ['Português (BR)', 'Português (PT)', 'English']],
            [['en', 'en_US' => 'American'], ['English', 'American']],
        ] as [$languages, $names]) {
            config()->set('manual.languages', $languages);
            $this->assertSame($names, array_values(ManualLanguages::labels()));
        }
    }

    public function test_every_screen_has_the_menu(): void {
        $this->writeDoc('pt_BR/quebrada.md', "---\ntitle: [x\n---\n");

        $this->get('/manual/nada')->assertNotFound()->assertSee('data-language-switcher', false);
        $this->get('/manual/quebrada')->assertStatus(500)->assertSee('data-language-switcher', false);
    }

    private function getJsonWithCookies(string $uri): \Illuminate\Testing\TestResponse {
        return $this->withCredentials()->getJson($uri)->assertOk();
    }
}
