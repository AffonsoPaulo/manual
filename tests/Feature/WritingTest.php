<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Checks\ConfigChecker;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Support\EditorLink;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Tests\ReadsPages;
use AffonsoPaulo\Manual\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What helps whoever writes the manual: commands, titles, blocks and translations.
 */
final class WritingTest extends TestCase {
    use ReadsPages;

    public function test_an_application_view_decides_the_options_of_its_block(): void {
        $views = $this->docsPath . '/_views/blocks';
        mkdir($views, 0755, true);
        file_put_contents($views . '/hero.blade.php', '<b>{{ $options["big"] }}</b>');
        app('view')->prependNamespace('manual', dirname($views));

        $this->assertStringContainsString('<b>1</b>', $this->html("[!HERO big=1]\na\n[/HERO]"));
        $this->assertSame([], $this->warnings('index.md'));
    }

    public function test_a_link_can_start_at_the_root_of_the_manual(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('1.notas/index.md', '# Notas');
        $this->writeDoc('1.notas/2.emitir.md', "# Emitir\n\n## Passo a passo");
        $this->writeDoc('outra.md', "---\nurl: ajuda/outra\n---\n# Outra");
        $this->writeDoc('_files/a.pdf', 'x');
        $this->writeDoc('_includes/aviso.md', '[i](@/notas/)');
        $this->writeDoc('a/b/p.md', '# P [1](@/) [2](@/notas/) [3](@/notas) [4](@/notas/emitir#passo-a-passo) [5](@/notas/2.emitir.md) [6](@/ajuda/outra) [](@/notas/emitir)' . "\n\n[!INCLUDE file=\"aviso.md\"]\n\n[7](@/_files/a.pdf)\n\n[!BUTTON] [8](@/notas)\n\n[!CARDS]\n- [](@/notas/emitir)\n[/CARDS]");

        $this->assertSame([], $this->warnings('a/b/p.md'));
        $html = app(ManualRepository::class)->page('a/b/p')->html;
        $this->assertStringNotContainsString('@/', $html);

        foreach (['manual">1<', 'manual/notas">2<', 'manual/notas">3<', 'manual/notas/emitir#passo-a-passo">4<', 'manual/notas/emitir">5<', 'manual/ajuda/outra">6<', 'manual/notas/emitir">Emitir<', 'manual/notas">i<'] as $link) {
            $this->assertStringContainsString($link, $html);
        }
    }

    public function test_an_item_of_the_cards_can_have_an_image(): void {
        $this->writeImage('a.png');
        $this->writeImage('a.dark.png');
        $this->writeDoc('b.md', "---\nicon: bell\n---\n# B");
        $html = $this->html("[!CARDS]\n- ![](@media/a.png) [Loja](https://x.test) Compre\n\n- ![](@media/a.png)\n\n  [](b.md)\n- [Sem](b.md)\n[/CARDS]");

        $this->assertSame(2, substr_count($html, 'manual-card-image'));
        $this->assertSame(2, substr_count($html, 'class="manual-only-dark"'));
        $this->assertSame(1, substr_count($html, 'manual-card-icon'));
        $this->assertStringContainsString('_media/a.dark.png', $html);
        $this->assertStringNotContainsString('data-manual-zoom', $html);
        $this->assertStringContainsString('Compre', $html);
    }

    public function test_details_and_titles_of_callouts(): void {
        $html = $this->html("# A\n\n[!DETAILS title=\"Não <chegou>?\"]\n## Dentro\n\ntexto\n[/DETAILS]\n\n[!DETAILS]\nb\n[/DETAILS]\n\n[!WARNING title=\"Sem volta\"]\nc\n[/WARNING]");

        $this->assertStringContainsString('<summary>Não &lt;chegou&gt;?<svg', $html);
        $this->assertStringContainsString('<summary>Detalhes<svg', $html);
        $this->assertStringContainsString('</svg>Sem volta</p>', $html);
        $this->getJson('/manual/_manual/search.json')->assertSee('chegou')->assertSee('Sem volta');
        $this->assertSame([], $this->warnings('index.md'));
    }

    public function test_tabs_with_text(): void {
        $html = $this->html("# A\n\n[!TABS]\n[!TAB title=\"Windows\"]\n1. um\n\n```bash tab=x\na\n```\n[/TAB]\n[!TAB title=macOS]\ndois\n[/TAB]\n[/TABS]\n\nfim");
        $this->assertMatchesRegularExpression('~<div class="manual-tabs">\s*<section class="manual-tab"  data-tab="Windows" >.*?</section>\s*<section class="manual-tab"  data-tab="macOS" >.*?</section>\s*</div>\s*<p>fim</p>~s', $html);
        $this->assertSame([], $this->warnings('index.md'));

        $this->html("[!TABS]\nsolto\n[!TAB]\na\n[/TAB]\n[/TABS]\n\n[!TAB title=x]\na\n[/TAB]\n\n[!TABS]\n[!TAB title=a]\n1\n[/TAB]\n[!TAB title=a]\n1\n[/TAB]\n[/TABS]\n\n[!TABS]\n[/TABS]");
        $this->assertSame([
            'line 1: everything between [!TABS] and [/TABS] must be inside a [!TAB title="…"] and its [/TAB].',
            'line 3: [!TAB] needs a name, such as [!TAB title="Windows"].',
            'line 8: [!TAB] only works between [!TABS] and [/TABS].',
            'line 12: two tabs of the same group are named "a". Give each one its own name.',
            'line 21: [!TABS] has no [!TAB title="…"] inside.',
        ], $this->warnings('index.md'));
    }

    public function test_addresses_that_are_not_text_or_have_sentences(): void {
        $this->writeDoc('a.md', "![a](@media/caf%E9.png) [b](caf%E9.md) [c](@file/caf%E9.pdf)\n\n[d](<1. Intro.md>) ![e](<@media/2. Tela.png>)");

        $this->get('/manual/a')->assertOk()
            ->assertSee('Broken link: <code>1. Intro.md</code>', false)
            ->assertSee('Missing image: <code>@media/2. Tela.png</code>', false);
        $this->assertSame([], app(ManualRepository::class)->build()['errors']);
        $this->assertCount(5, $this->warnings('a.md'));
    }

    public function test_an_empty_editor_is_the_default(): void {
        $this->writeDoc('a.md', '# A');
        config()->set('manual.editor', '');
        $this->app['env'] = 'local';

        $this->assertStringStartsWith('vscode://', (string) EditorLink::to('a.md'));
        $this->assertSame([], app(ConfigChecker::class)->warnings());
    }

    public function test_marked_lines_of_code(): void {
        $html = $this->html("```php mark=\"1,3-4\" wrap\na\nb\nc\nd\n```\n\n``` mark=9\na\n```\n\n```bash mark=\"x\"\na\n```");

        $this->assertStringContainsString('data-language="php" data-overflow="wrap" data-mark="1,3-4"', $html);
        $this->assertCount(2, $this->warnings('index.md'));
        $this->assertStringContainsString('line 8: mark="9" must have the numbers of lines of this code, which has 1', $this->warnings('index.md')[0]);
    }

    public function test_spaces_copied_from_other_programs_work(): void {
        $this->writeDoc('a.md', "---\ntitle:\u{A0}Oi\n---\n##\u{A0}Parte\n\n-\u{A0}item");
        $this->get('/manual/a')->assertOk()->assertSee('<h1', false)->assertSee('id="parte"', false)->assertSee('<li>item</li>', false);

        $this->writeDoc('a.md', mb_convert_encoding("##\u{A0}Seção\n\n> -\u{A0}item", 'Windows-1252', 'UTF-8'));
        $this->get('/manual/a')->assertSee('>Seção</h2>', false)->assertSee('<li>item</li>', false);

        $this->writeDoc('a.md', "---\nmiddleware:\u{A0}auth\n---\n# A");
        $this->assertNotSame(200, $this->get('/manual/a')->getStatusCode());
    }

    public function test_titles_and_descriptions_are_written_freely(): void {
        $this->writeDoc('a.md', "---\ntitle: Nota: o \"erro\" #42 da nota\ndescription: Impostos: como são\ncolor: #fff\n---\ntexto");
        $this->get('/manual/a')->assertOk()->assertSee('Nota: o "erro" #42 da nota')->assertSee('Impostos: como são');

        foreach (['Guia # TODO: rever' => 'Guia', 'A: b # nota #2' => 'A: b', '#42 no ERP' => '#42 no ERP', 'C# básico' => 'C# básico', 'Guia #' => 'Guia', 'Fim:' => 'Fim:'] as $written => $title) {
            $this->writeDoc('t.md', "---\ntitle: $written\n---\ntexto");
            $this->assertSame($title, app(ManualRepository::class)->page('t')->document->title, $written);
        }

        $this->writeDoc('a.md', "---\ntitle: 'A: b' # comentário\ndescription: >\n  c: d\n---\ntexto");
        $this->get('/manual/a')->assertOk()->assertSee('A: b')->assertSee('c: d')->assertDontSee('comentário');
    }

    public function test_a_missing_space_in_the_settings_is_explained(): void {
        foreach (["title:Oi" => 2, "title:Oi: tudo" => 2, "order: 1\ntitle:Oi" => 3] as $settings => $line) {
            $this->writeDoc('a.md', "---\n$settings\n---\n# A");
            $this->artisan('manual:build')->expectsOutputToContain('Add a space after "title:", at line ' . $line . '.')->assertFailed();
        }
    }

    public function test_a_page_goes_to_the_folder_shown_in_the_menu(): void {
        $this->writeDoc('3.contas-a-pagar/a.md', '# A');
        $this->writeDoc('_media/a.png', 'x');
        $this->artisan('manual:make', ['name' => 'images/Formatos'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/images/formatos.md');
        $this->artisan('manual:make', ['name' => 'Contas a pagar/Estornar boleto'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/3.contas-a-pagar/estornar-boleto.md');
    }

    public function test_new_folders_have_clean_names_and_keep_their_title(): void {
        $this->artisan('manual:make', ['name' => 'Contas a pagar/2. Gestão de ERP/Pagar um boleto'])->assertSuccessful();

        $this->assertFileDoesNotExist($this->docsPath . '/contas-a-pagar/index.md');
        $this->assertSame("# Gestão de ERP\n", file_get_contents($this->docsPath . '/contas-a-pagar/2.gestao-de-erp/index.md'));
        $this->get('/manual/contas-a-pagar/gestao-de-erp/pagar-um-boleto')->assertOk();
        $this->get('/manual/contas-a-pagar/gestao-de-erp')->assertOk()->assertSee('Pagar um boleto');
    }

    public function test_new_folders_do_not_break_what_exists(): void {
        $this->writeDoc('gestao.md', '# Gestão');
        $this->artisan('manual:make', ['name' => 'Gestão/Pagar um boleto'])->expectsOutputToContain('move it to "gestao/index.md"')->assertSuccessful();
        $this->assertFileDoesNotExist($this->docsPath . '/gestao/index.md');
        $this->artisan('manual:make', ['name' => 'Férias/'])->assertSuccessful();
        $this->assertStringContainsString('# Férias', (string) file_get_contents($this->docsPath . '/ferias.md'));
        $this->artisan('manual:make', ['name' => 'Saúde / Index'])->assertSuccessful();
        $this->assertStringContainsString('# Saúde', (string) file_get_contents($this->docsPath . '/saude/index.md'));
        $this->artisan('manual:make', ['name' => 'Saúde'])->expectsOutputToContain('"saude/index.md" already is the page of this address')->assertFailed();
        $this->assertFileDoesNotExist($this->docsPath . '/saude.md');
        $this->artisan('manual:make', ['name' => 'Secretária/Plano', '--draft' => true])->expectsOutputToContain('also as a draft')->assertSuccessful();
        $this->artisan('manual:build')->assertSuccessful();
        config()->set('app.debug', false);
        $this->get('/manual/secretaria')->assertNotFound();
        $this->get('/manual')->assertDontSee('Secretária');
    }

    public function test_a_page_with_a_number_is_not_created_twice(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/2.p.md', '# P');
        $this->writeDoc('en/1.p.md', '# P');
        $this->writeDoc('en/versoes/11.0/a.md', '# A');

        $this->artisan('manual:make', ['name' => 'p', '--language' => 'pt_BR'])->expectsOutputToContain('"2.p.md" already exists')->assertFailed();
        $this->artisan('manual:make', ['name' => 'versoes/1.10/a', '--language' => 'pt_BR'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/pt_BR/versoes/1.10/a.md');
        $this->writeDoc('en/C#/a.md', '# A');
        $this->artisan('manual:make', ['name' => 'C++/a', '--language' => 'pt_BR'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/pt_BR/C++/a.md');
        $this->artisan('manual:make', ['name' => 'Versão 1.10', '--language' => 'pt_BR'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/pt_BR/versao-1-10.md');
    }

    public function test_a_title_after_other_text_appears_once(): void {
        $this->writeDoc('a.md', "Versão 2\n\n# Guia\n\ntexto [volta](#guia)");
        $html = (string) $this->get('/manual/a')->assertOk()->assertSee('Versão 2')->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame([], $this->warnings('a.md'));
    }

    public function test_a_readme_may_be_the_page_of_its_folder(): void {
        $this->writeDoc('x/README.md', '# X');
        $this->writeDoc('y/index.md', '# Y');
        $this->writeDoc('y/README.md', '# Z');

        $this->assertSame(['to make this the page of its folder, rename it to "index.md".'], $this->warnings('x/README.md'));
        $this->assertSame([], $this->warnings('y/README.md'));
    }

    public function test_what_separates_a_card_from_its_text_does_not_appear(): void {
        $this->writeDoc('b.md', '# B');
        $this->writeDoc('a.md', "[!CARDS]\n- [B](b.md): dois\n- [B](b.md) — traço\n- [B](b.md) -5 graus\n[/CARDS]");
        $html = (string) $this->get('/manual/a')->assertOk()->getContent();

        foreach (['>dois<', '>traço<', '>-5 graus<'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    #[DataProvider('freeTexts')]
    public function test_a_title_may_start_with_anything(string $written, string $title): void {
        $this->writeDoc('a.md', "---\ndescription: " . $written . "\nimage: @media/a b.svg # capa\nmiddleware: web\n---\n# A");
        $document = app(DocumentScanner::class)->scan()->documentForRoute('a');

        $this->assertSame($title, $document?->description);
        $this->assertSame('@media/a b.svg', $document->frontMatter['image']);
        $this->assertSame(['web'], $document->frontMatter['middleware']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function freeTexts(): iterable {
        yield 'quoted word' => ['"Fragile" labels: how', '"Fragile" labels: how'];
        yield 'single quotes' => ["'A' and 'B' # note", "'A' and 'B'"];
        yield 'apostrophe in quotes' => ["'What's new'", "What's new"];
        yield 'quotes in quotes' => ['"Click "Save" to finish"', 'Click "Save" to finish'];
        yield 'two quoted words' => ['"A" and "B"', '"A" and "B"'];
        yield 'long' => ["'" . str_repeat('ab ', 9000) . "c'", str_repeat('ab ', 9000) . 'c'];
        yield 'all quoted' => ['"A: b # c" # note', 'A: b # c'];
        yield 'all in single quotes' => ["'It''s'", "It's"];
        yield 'bold' => ['**Important** rules', '**Important** rules'];
        yield 'link' => ['[Draft] rules', '[Draft] rules'];
        yield 'mention' => ['@team first', '@team first'];
        yield 'greater' => ['> 10 boxes', '> 10 boxes'];
        yield 'percent' => ['% of returns', '% of returns'];
        yield 'code' => ['`ps` command', '`ps` command'];
        yield 'dash' => ['- a', '- a'];
        yield 'lines' => ["|\n  A: b\n  c", "A: b\nc"];
    }

    public function test_one_word_and_hyphens_are_titles_too(): void {
        $this->artisan('manual:make', ['name' => 'Financeiro/Raio-X'])->assertSuccessful();
        $this->artisan('manual:make', ['name' => 'Financeiro/Boletos'])->expectsOutputToContain('/manual/financeiro/boletos')->assertSuccessful();
        $this->artisan('manual:make', ['name' => 'Check-in/FAQ'])->assertSuccessful();

        $this->assertSame(['check-in', 'financeiro'], array_map(basename(...), glob($this->docsPath . '/*', GLOB_ONLYDIR) ?: []));
        $this->get('/manual/financeiro/raio-x')->assertOk()->assertSee('<h1>Raio-X</h1>', false);
        $this->get('/manual/check-in')->assertOk()->assertSee('<h1>Check-in</h1>', false);
        $this->get('/manual/check-in/FAQ')->assertOk();
    }

    public function test_a_translation_has_the_position_of_the_original(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', "# I\n\n[!CARDS from=sections only=\"alfa\"]");
        $this->writeDoc('pt_BR/2.alfa/1.p.md', '# P');
        $this->writeDoc('en/index.md', "---\nredirect_from: alfa/p\n---\n# I\n\n[!CARDS from=sections only=\"alfa, beta\"]");

        $warnings = ManualLanguages::using('en', fn(): array => $this->warnings('index.md'));
        $this->assertStringContainsString('does nothing, because that address leads to "pt_BR/2.alfa/1.p.md"', $warnings[0]);
        $this->assertStringContainsString('there is no section named "beta"', $warnings[1]);
        $this->assertCount(2, $warnings);

        $this->artisan('manual:make', ['name' => 'alfa/p', '--language' => 'en'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/en/2.alfa/1.p.md');
    }

    public function test_a_translation_keeps_the_settings_that_are_the_same(): void {
        config()->set('manual.languages', ['en', 'pt_BR']);
        $this->writeDoc('en/finance/close.md', "---\nslug: closing\nkey: finance.close\nicon: receipt\norder: 2\ndescription: How\n---\n# Close");

        $this->artisan('manual:make', ['name' => 'finance/close', '--language' => 'pt_BR', '--title' => 'Fechar o mês'])
            ->expectsOutputToContain('/manual/finance/closing')->assertSuccessful();
        $contents = (string) file_get_contents($this->docsPath . '/pt_BR/finance/close.md');
        $this->assertStringContainsString("slug: closing\nkey: finance.close\nicon: receipt\norder: 2\n", $contents);
        $this->assertStringNotContainsString('How', $contents);
        $this->artisan('manual:build')->doesntExpectOutputToContain('Not t')->assertSuccessful();

        config()->set('app.debug', false);
        $this->writeDoc('en/finance/close.md', "---\nslug: closing\ndraft: true\ncolor: #0f766e\n---\n# Close");
        $this->artisan('manual:make', ['name' => 'finance/close', '--language' => 'pt_BR', '--force' => true])->assertSuccessful();
        $this->assertStringContainsString("slug: closing\ndraft: true\ncolor: '#0f766e'\n", (string) file_get_contents($this->docsPath . '/pt_BR/finance/close.md'));
        $this->writeDoc('en/finance/close.md', "---\nslug: closing\ncolor: [#0f766e, #2dd4bf] # par\n---\n# Close");
        $this->artisan('manual:make', ['name' => 'finance/close', '--language' => 'pt_BR', '--force' => true])->assertSuccessful();
        $this->assertStringContainsString("color:\n  - '#0f766e'\n  - '#2dd4bf'\n", (string) file_get_contents($this->docsPath . '/pt_BR/finance/close.md'));
        config()->set('app.debug', true);
        $this->writeDoc('en/finance/close.md', "---\nslug: closing\n---\n# Close");

        $this->writeDoc('pt_BR/finance/close.md', '# Fechar');
        $this->artisan('manual:build')->expectsOutputToContain('Not the translation of the same file in "en"')->assertSuccessful();
    }

    public function test_languages_in_a_manual_that_has_pages_tell_where_to_move_them(): void {
        $this->writeDoc('index.md', '# A');
        config()->set('manual.languages', ['en', 'es']);

        $this->artisan('manual:build')->expectsOutputToContain('Move each page and section to the one of its language, such as "en".')->doesntExpectOutputToContain('manual:init')->assertSuccessful();
    }

    public function test_a_title_may_have_an_address_of_its_own(): void {
        $this->writeDoc('a.md', "# **Compras** {#compras}\n\n[um](#1.-solicitação) [dois](b.md#prazo) [três](#prazo)\n\n## **1\\. Solicitação** {#1.-solicitação}\n\n## Prazo\n\n## Um `código` {#x_y_z}\n\n## Outro {#x_y_z}\n\n## Menu {#manual-tab-1}\n\n## Uso {#manual-de-uso}\n\n## {#so}\n\n## `{#fica}`\n\n## Meta {#50%-a}\n\n## Dica {#d'agua}");
        $this->writeDoc('b.md', "# B\n\n## Prazo de entrega até sexta {#prazo}");

        $this->assertSame([], $this->warnings('a.md'));
        $html = (string) $this->get('/manual/a')->assertOk()->assertSee('<title>Compras ·', false)->getContent();

        foreach (['id="1.-solicitação"><strong>1. Solicitação</strong></h2>', 'id="prazo">Prazo<', 'id="x_y_z">Um <code>código</code></h2>', 'id="outro">Outro<', 'id="menu">Menu<', 'id="manual-de-uso">Uso<', 'id="meta">Meta<', 'id="dica">Dica<', '>{#so}<', '<code>{#fica}</code>'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_a_folder_that_is_not_in_the_menu_does_not_repeat_the_page(): void {
        $this->writeDoc('novidades.md', '# Novidades');
        $this->writeDoc('novidades/v1.md', "---\nhidden: true\n---\n# V1");
        $this->writeDoc('指南.md', '# 概述');
        $this->writeDoc('指南/a.md', '# A');
        $this->artisan('manual:build', ['--strict' => true])->assertSuccessful();

        $this->writeDoc('novidades/v2/a.md', '# A');
        $this->assertStringContainsString('novidades/index.md', implode('', $this->warnings('novidades.md')));
        $this->writeDoc('guia/x/a.md', '# A');
        $this->artisan('manual:make', ['name' => 'guia'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/guia/index.md');
    }

    public function test_a_page_with_the_name_of_a_folder_is_the_one_of_the_folder(): void {
        $this->writeDoc('2.agenda/a.md', '# A');
        $this->artisan('manual:make', ['name' => 'Agenda'])->expectsOutputToContain('/manual/agenda')->assertSuccessful();
        $this->assertStringContainsString('# Agenda', $this->files->get($this->docsPath . '/2.agenda/index.md'));
        $this->assertFileDoesNotExist($this->docsPath . '/agenda.md');
        $this->artisan('manual:make', ['name' => 'Agenda'])->assertFailed();

        // Who writes the name of the file wants that file.
        $this->writeDoc('guia/a.md', '# A');
        $this->artisan('manual:make', ['name' => 'guia.md'])->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/guia.md');
        $this->assertStringContainsString('move the page to "guia/index.md"', implode("\n", $this->warnings('guia.md')));
        $this->files->move($this->docsPath . '/guia.md', $this->docsPath . '/1.guia.md');
        $this->files->moveDirectory($this->docsPath . '/guia', $this->docsPath . '/3.guia');
        $this->assertStringContainsString('move the page to "3.guia/index.md"', implode("\n", $this->warnings('1.guia.md')));
        $this->writeDoc('1.guia.md', '# Visão geral');
        $this->assertSame([], $this->warnings('1.guia.md'));
    }

    public function test_a_copied_address_is_not_repeated(): void {
        $this->writeDoc('a.md', "---\nurl: /manual/ajuda/notas\n---\n# A");
        $this->get('/manual/ajuda/notas')->assertOk();

        $this->writeDoc('a.md', "---\nurl: https://x.test/ajuda\n---\n# A");
        $this->artisan('manual:build')->expectsOutputToContain('must be only the path of the page')->assertFailed();
        $this->artisan('manual:make', ['name' => 'z', '--slug' => 'a', '--url' => 'b'])->expectsOutputToContain('Use --slug or --url')->assertFailed();
        $this->artisan('manual:make', ['name' => 'z', '--url' => 'https://x.test/a'])->expectsOutputToContain('must be only the path')->assertFailed();
        $this->assertFileDoesNotExist($this->docsPath . '/z.md');
    }

    public function test_the_page_knows_when_its_cards_change(): void {
        $this->writeDoc('g/index.md', '# G');
        $this->writeDoc('g/a.md', "---\ndescription: um\n---\n# A");
        $before = app(ManualRepository::class)->page('g')->version;
        $this->writeDoc('g/a.md', "---\ndescription: dois\n---\n# A");
        $this->assertNotSame($before, app(ManualRepository::class)->page('g')->version);
    }
}
