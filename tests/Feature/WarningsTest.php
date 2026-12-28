<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Checks\ConfigChecker;
use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\PageProblem;
use AffonsoPaulo\Manual\Support\Suggestion;
use AffonsoPaulo\Manual\Tests\ReadsPages;
use AffonsoPaulo\Manual\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What the author is told about mistakes, in the page and in the command.
 */
final class WarningsTest extends TestCase {
    use ReadsPages;

    public function test_warnings_suggest_what_the_author_meant(): void {
        $this->writeImage('Telas/Login.png');
        $this->writeDoc('1.guia/2.instalação.md', "# I\n\n## Passo a passo");
        $this->writeDoc('guia/a.md', "---\ntitel: A\norde: 2\nautor: eu\n---\n# A\n\n[x](instalacao.md) [y](instalação.md#passo-a-pasos) [z](/instalação.md) [w](nada-parecido.md)\n\n![](@media/login.png)\n\n[!CARDS colums=2 from=page]\n\n[!CARD]\n\n[!HERO big=1]\na\n[/HERO]\n\n[!NOTE] Texto na mesma linha\n\n> [!TIP]\n> certo");

        $this->assertSame([
            '"titel" does nothing. Did you mean "title"?',
            '"orde" does nothing. Did you mean "order"?',
            'line 12: "from=page" does not exist in [!CARDS]. Use sections, pages, recent.',
            'line 12: "colums" does not exist in [!CARDS]. Did you mean "columns"?',
            'line 14: there is no block named [!CARD]. Did you mean "[!CARDS]"?',
            'line 16: "big" does not exist in [!HERO]. Use align.',
            'line 20: [!NOTE] appears as text. A block must be alone in its line, with its options written as name="value".',
            'broken link: instalacao.md. Did you mean "instalação.md"?',
            'broken link: instalação.md#passo-a-pasos. Did you mean "instalação.md#passo-a-passo"?',
            'broken link: /instalação.md. Did you mean "/guia/instalação.md"?',
            'broken link: nada-parecido.md',
            'missing image: @media/login.png. Did you mean "@media/Telas/Login.png"?',
        ], $this->warnings('guia/a.md'));
    }

    public function test_a_suggestion_is_only_for_typing_mistakes(): void {
        $this->assertNull(Suggestion::closest('author', ['order', 'title', 'layout']));
        $this->assertSame('Title', Suggestion::closest('title', ['titles', 'Title']));
        $this->assertNull(Suggestion::closestFile('guides/index.md', ['a/index.md', 'b/index.md']));
    }

    public function test_strict_fails_when_there_is_a_warning(): void {
        $this->writeDoc('index.md', '# A');
        $this->artisan('manual:build --strict')->assertSuccessful();

        $this->writeDoc('index.md', '# A [b](nada.md)');
        $this->artisan('manual:build')->expectsOutputToContain('index.md: broken link in line 1: nada.md')->assertSuccessful();
        $this->artisan('manual:build --strict')->expectsOutputToContain('are errors')->assertFailed();
    }

    public function test_the_page_shows_its_warnings_only_while_debugging(): void {
        $this->writeDoc('index.md', "# A\n\n[b](nada.md)\n\n[!XYZ]");
        $html = $this->get('/manual')->assertSee('2 pontos para revisar nesta página')->assertSee('There is no block named <code>[!XYZ]</code>', false)->assertSee('index.md:5')->getContent();
        $this->assertMatchesRegularExpression('/<body\s+data-debug="[0-9a-f]{32}"/', $html);
        $this->assertSame($html, $this->get('/manual')->getContent());

        $this->writeDoc('index.md', "# A\n\n[b](nada.md)\n\n[!XYZ] outro");
        $this->assertNotSame($this->version($html), $this->version((string) $this->get('/manual')->getContent()));

        config()->set('app.debug', false);
        $this->get('/manual')->assertDontSee('revisar')->assertDontSee('data-debug', false);
    }

    public function test_the_warnings_of_a_page_say_what_where_and_how(): void {
        $this->writeDoc('_includes/aviso.md', '[z](fora.md)');
        $this->writeDoc('guia/a.md', "---\ndescricao: x\n---\n# A\n\n[b](nada.md)\n\n[!DICA]\n\n[](https://x.test) ![Ola. \"<b>](@media/) [c](<a b.md>)\n\n[!INCLUDE file=\"aviso.md\"]");
        $problems = array_map(
            fn(PageProblem $problem): array => [(string) $problem->text, (string) $problem->solution, $problem->place],
            PageProblem::all($this->warningsWithLines('guia/a.md'), app(ManualRepository::class)->page('guia/a')->document),
        );

        $this->assertContains(['<code>descricao</code> does nothing', 'Did you mean <code>description</code>?', 'guia/a.md'], $problems);
        $this->assertContains(['Broken link: <code>nada.md</code>', '', 'guia/a.md:6'], $problems);
        $this->assertContains(['There is no block named <code>[!DICA]</code>', 'Did you mean <code>[!TIP]</code>?', 'guia/a.md:8'], $problems);
        $this->assertContains(['Broken link: <code>a b.md</code>', '', 'guia/a.md:10'], $problems);
        $this->assertContains(['Broken link: <code>fora.md</code>', '', '_includes/aviso.md'], $problems);
        $this->assertStringNotContainsString('<b>', implode('', array_merge(...$problems)));
    }

    public function test_the_place_of_a_warning_opens_the_file(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('_includes/aviso.md', '[z](fora.md)');
        $this->writeDoc('pt_BR/a b.md', "# A\n\n[b](nada.md)\n\n[!INCLUDE file=\"aviso.md\"]");
        $root = str_replace(['%2F', '%5C', '%3A'], ['/', '/', ':'], rawurlencode($this->docsPath));
        $this->get('/manual/a b')->assertOk()->assertSee('title="a b.md:3">a b.md:3</code>', false);

        config()->set('manual.edit_url', 'https://github.com/x/y/edit/main/docs/{path}');
        $this->get('/manual/a b')->assertSee('href="https://github.com/x/y/blob/main/docs/pt_BR/a%20b.md?plain=1#L3"', false)
            ->assertSee('href="https://github.com/x/y/edit/main/docs/_includes/aviso.md"', false);

        app()->detectEnvironment(fn(): string => 'local');
        $this->get('/manual/a b')->assertSee('href="vscode://file/' . $root . '/pt_BR/a%20b.md:3"', false)->assertSee('/_includes/aviso.md:1"', false);

        config()->set('app.editor', ['name' => 'phpstorm']);
        $this->get('/manual/a b')->assertSee('href="phpstorm://open?file=' . $root . '/pt_BR/a%20b.md&amp;line=3"', false);

        config()->set('manual.editor', 'meu://{file}#{line}');
        $this->get('/manual/a b')->assertSee('href="meu://' . $root . '/pt_BR/a%20b.md#3"', false);

        config()->set('manual.editor', 'phpstrom');
        $this->assertContains('there is no editor named "phpstrom". Did you mean "phpstorm"?', app(ConfigChecker::class)->warnings());
        $this->get('/manual/a b')->assertOk()->assertDontSee('phpstrom');
    }

    public function test_a_mistake_in_a_link_from_the_root_has_a_suggestion(): void {
        Route::get('/vendas', fn(): string => '');
        $this->writeDoc('notas/index.md', '# Notas');
        $this->writeDoc('notas/emitir.md', '# Emitir');
        $this->writeDoc('vendas.md', '# Vendas');
        $this->writeDoc('a/b.md', '# B [1](@/notas/emitri) [0](@/nota/) [2](/notas/emitir) [3](/notas/#x) [4](/vendas) [5](/painel) [6](@/nada-parecido/) [7](/) [8](/manual) [9](@/notas/emitir#nada) ![t](@/)');

        $this->assertSame([
            'line 1: the image "t" has no file. Write ![t](@media/name.png).',
            'broken link: @/notas/emitri. Did you mean "@/notas/emitir"?',
            'broken link: @/nota/. Did you mean "@/notas"?',
            'broken link: /notas/emitir. Did you mean "@/notas/emitir"?',
            'broken link: /notas/. Did you mean "@/notas/"?',
            'broken link: @/nada-parecido/',
            'broken link: @/notas/emitir#nada',
        ], $this->warnings('a/b.md'));
        $this->assertStringContainsString('href="http://localhost/manual/nada-parecido" data-broken-link', app(ManualRepository::class)->page('a/b')->html);

        // Without a prefix, the same address may be of the manual.
        config()->set('manual.route_prefix', '');
        $this->assertStringNotContainsString('/notas/emitir. ', implode('', $this->warnings('a/b.md')));
    }

    public function test_not_found_tells_how_to_create_the_page_only_while_debugging(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual/guia/primeiros-passos')->assertNotFound()->assertSee('php artisan manual:make guia/primeiros-passos');
        $this->get('/manual/a;rm%20-rf')->assertNotFound()->assertDontSee('manual:make');

        config()->set('app.debug', false);
        $this->get('/manual/guia/primeiros-passos')->assertNotFound()->assertDontSee('manual:make');
    }

    public function test_what_is_not_an_image_has_a_warning(): void {
        $this->writeDoc('_files/guia.pdf', '%PDF-1.4');
        $this->writeDoc('a.md', "![Guia](@file/guia.pdf)\n\n![Som](@media/som.mp3)\n\n[!VIDEO @media/a.mp4]\n\n<video src=\"a.mp4\"></video>");

        $this->assertSame([
            'line 1: "@file/guia.pdf" is not an image or a video, so it does not appear. Write [!FILE url="@file/guia.pdf" title="…"].',
            'line 5: there is no block named [!VIDEO]. A video is written like an image: ![What it shows](@media/a.mp4).',
            'line 7: "<video src="a.mp4">" does not appear, because HTML is removed. Write ![What it shows](@media/tour.mp4).',
            'broken link in line 3: @media/som.mp3. Put it in the folder "_files" and write [Text](@file/som.mp3) or [!FILE url="@file/som.mp3"].',
        ], $this->warningsWithLines('a.md'));

        // In the wrong folder, it is never served.
        $this->writeDoc('_media/guia.pdf', '%PDF-1.4');
        $this->writeDoc('a.md', "![x](nada.pdf) [Guia](@media/guia.pdf)\n\n[!CARDS]\n- ![Tour](https://youtu.be/abcdefghijk) Veja.\n[/CARDS]");
        $this->assertSame([
            'broken link in line 1: nada.pdf. Put it in the folder "_files" and write [Text](@file/nada.pdf) or [!FILE url="@file/nada.pdf"].',
            'broken link in line 1: @media/guia.pdf. Put it in the folder "_files" and write [Text](@file/guia.pdf) or [!FILE url="@file/guia.pdf"].',
        ], $this->warningsWithLines('a.md'));
        $this->get('/manual/a')->assertSee('Broken link: <code>@media/guia.pdf</code>', false);

        $this->writeDoc('_media/n.txt', 'x');
        $this->writeDoc('_files/n.txt', 'x');
        $this->writeDoc('a.md', "![a](@file/n.txt)\n\n[b](@media/n.txt) [c](<@media/o guia.pdf>)\n\n[!CARDS]\n- [L](https://e.com) txt\n  - [M](https://f.com)\n  - solto\n[/CARDS]");
        $this->assertSame([
            'line 1: "@file/n.txt" is not an image or a video, so it does not appear. Write [!FILE url="@file/n.txt" title="…"].',
            'line 5: "solto" does not appear, because each card of [!CARDS] is an item with a link: "- [Title](page.md) Description".',
            'broken link in line 3: @media/n.txt. Put it in the folder "_files" and write [Text](@file/n.txt) or [!FILE url="@file/n.txt"].',
            'broken link in line 3: @media/o guia.pdf. Put it in the folder "_files" and write [Text](<@file/o guia.pdf>) or [!FILE url="@file/o guia.pdf"].',
        ], $this->warningsWithLines('a.md'));
    }

    public function test_an_error_in_a_page_does_not_open_its_translation(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/financas.md', "---\nurl: financeiro\n---\nSegredo");

        foreach (["url: financeiro\nmiddleware: auth\n---\n[!INCLUDE file=nada.md]", "url: 'financeiro' # novo\nmiddleware: auth\norder: primeira\n---\nx", "slug: financeiro\nmiddleware: auth\ntitle: a: b\n---\nx", "url: financeiro\nmiddleware: auth\ntitle: a: b\n---\n```\nurl: outra\n```", "\"url\": financeiro\nniddlewere: auth\n---\nx", "url: financeiro\nmiddleware: auth\n\nurl: outra", "url: >\n  financeiro\nmiddleware: auth\norder: x\n---\nx", "{url: financeiro, middleware: auth, order: x}\n---\nx", "{url: financeiro, middleware: auth, order: x\n---\nx", "url: \"finan\\u0063eiro\"\nmiddleware: auth\norder: x\n---\nx", "url:\n  financeiro\nmiddleware: auth\ntitle: [x\n---\nx", "url: >\n\n  financeiro\nmiddleware: auth\ntitle: [x\n---\nx"] as $settings) {
            $this->writeDoc('en/money.md', "---\n" . $settings);
            $response = $this->getJson('/manual/financeiro')->assertDontSee('Segredo');
            $this->assertContains($response->getStatusCode(), [401, 403, 500]);
        }
    }

    public function test_wrong_values_of_blocks_and_code_are_shown(): void {
        $this->writeDoc('notas/index.md', '# Notas');
        $this->writeDoc('a.md', "[!CARDS from=sections only=\"nota,xyz\" columns=5 icons=no]\n\n[!CARDS from=recent limit=abc]\n\n```php marks=\"2\" title=\"x\"\na\n```\n\ntexto\n[!INCLUDE a.md]\n\n[!BUTON] [x](a.md) e [!ICON gihub] [y](a.md) e [!BUTTON outlin] [z](a.md)\n\n[!CALLOUT]\nx\n[/CALLOUT]");

        $this->assertSame([
            'line 1: columns="5" does not exist in [!CARDS]. Use 1, 2, 3, 4.',
            'line 1: icons="no" does not exist in [!CARDS]. Use true, false.',
            'line 1: there is no section named "nota", in the "only" of [!CARDS]. Did you mean "notas"?',
            'line 1: there is no section named "xyz", in the "only" of [!CARDS]. Use notas.',
            'line 3: limit="abc" in [!CARDS] must be a number.',
            'line 5: "marks" does nothing in a block of code. Use tab="Name", mark="2,4-6" or wrap.',
            'line 9: [!INCLUDE] appears as text. A block must be alone in its line, with its options written as name="value".',
            'line 12: [!BUTON] appears as text. Did you mean "[!BUTTON]"?',
            'line 12: there is no icon named "gihub". Did you mean "github"?',
            'line 12: "outlin" does not exist in [!BUTTON]. Use [!BUTTON] or [!BUTTON outline].',
            'line 14: there is no block named [!CALLOUT].',
        ], $this->warnings('a.md'));
        $this->get('/manual/a')->assertOk();
    }

    public function test_valid_content_has_no_warning(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('_files/f.png', 'x');
        $this->writeDoc('_files/modelo.md', '# M');
        $this->writeDoc('pt_BR/index.md', "---\nautor: Eu\nmiddle_name: M\ncover: x.png\n---\n\\[!NOTE] como texto\n\n[!CARDS]\n<!-- - [Old](old.md) -->\n\n- [e](https://x.test)\n[/CARDS]\n\n![f](@file/f.png) [m](@file/modelo.md) [e](https://x.test/a.xlsx) [r](/relatorio.pdf)\n\n[t]({{ doc_public('vendas') }})");
        $this->writeDoc('pt_BR/vendas.md', "---\ndraft: true\n---\n# V");
        $this->writeDoc('en/sales.md', "---\nurl: vendas\n---\n# S");

        $this->assertSame([], $this->warnings('index.md'));
        $this->get('/manual')->assertSee('src="http://localhost/manual/_files/f.png?manual_language=pt_BR"', false)->assertSee('href="http://localhost/manual/_files/modelo.md?manual_language=pt_BR"', false);
    }

    public function test_checking_a_link_does_not_change_the_route_of_the_request(): void {
        $this->writeDoc('a.md', '[a](/manual/nada) [b](/manual/api)');
        $this->get('/manual/a')->assertOk();

        $this->assertSame('a', app('router')->current()?->parameter('path'));
    }

    public function test_the_command_shows_the_message_as_it_is(): void {
        $this->writeDoc('a.md', 'x <info>');
        $this->artisan('manual:build')->expectsOutputToContain('"<info>" does not appear, because HTML is removed. To show it, put it between backticks.');
        $this->artisan('manual:make', ['name' => 'guia/Trocas'])->assertSuccessful();
        $this->assertContains('trocas.md', array_map(basename(...), glob($this->docsPath . '/guia/*') ?: []));
    }

    public function test_routes_of_the_application_below_the_prefix_are_not_broken(): void {
        $this->writeDoc('guia/index.md', '# G');
        $this->writeDoc('a.md', '[a](/manual/api) [b](/manual/index) [c](/manual/guia/index)');

        $this->assertSame([], $this->warnings('a.md'));
    }

    public function test_a_file_beside_the_page_is_not_a_file_to_download(): void {
        $this->writeDoc('_files/modelo.xlsx', 'x');
        $this->writeDoc('guia/planilha.csv', 'x');
        $this->writeDoc('guia/a.md', "[a](planilha.csv) [b](modelo.xlsx) [c](@flie/modelo.xlsx) [d](example.com)\n\n[!CARDS from=pages limit=1]");

        $this->assertSame([
            'line 3: "limit" in [!CARDS] only works with from=recent.',
            'broken link: planilha.csv. Put it in the folder "_files" and write "@file/planilha.csv".',
            'broken link: modelo.xlsx. Did you mean "@file/modelo.xlsx"?',
            'broken link: @flie/modelo.xlsx. Did you mean "@file/modelo.xlsx"?',
            'broken link: example.com. Did you mean "https://example.com"?',
        ], $this->warnings('guia/a.md'));
    }

    #[DataProvider('silentMistakes')]
    public function test_what_would_not_appear_has_a_warning(string $contents, string $warning): void {
        $this->writeDoc('_files/b.pdf', 'x');
        $this->writeDoc('b.md', '# B');
        $this->writeDoc('a.md', $contents);

        $this->assertSame([$warning], $this->warnings('a.md'));
    }

    public static function silentMistakes(): iterable {
        $card = 'does not appear, because each card of [!CARDS] is an item with a link: "- [Title](page.md) Description".';

        yield 'card without item' => ["[!CARDS]\n[B](b.md) text\n[/CARDS]", 'line 1: "B text" ' . $card];
        yield 'card without link' => ["[!CARDS]\n- [B](b.md)\n- text\n[/CARDS]", 'line 1: "text" ' . $card];
        yield 'cards without content' => ["[!CARDS]\n[/CARDS]", 'line 1: [!CARDS] is empty. Write an item for each card, such as "- [Title](page.md) Description", or use from=sections.'];
        yield 'button in its own line' => ['[!BUTTON]', 'line 1: [!BUTTON] goes before a link, in the same line: [!BUTTON] [Text](page.md).'];
        yield 'style of button' => ['[!BUTTON primary] [B](b.md)', 'line 1: "primary" does not exist in [!BUTTON]. Use [!BUTTON] or [!BUTTON outline].'];
        yield 'unknown marker' => ['[!LINKTO] [B](b.md)', 'line 1: [!LINKTO] appears as text. Before a link, use [!BUTTON], [!BUTTON outline] or [!ICON name].'];
        yield 'icon without name' => ['[!ICON] [B](b.md)', 'line 1: [!ICON] needs a name, such as [!ICON github]. The names are in https://lucide.dev/icons.'];
        yield 'spaces in the address' => ['See [B](@file/my b.pdf) (a note.md)', 'line 1: the address has spaces, so the link appears as text. Write (<@file/my b.pdf>).'];
        yield 'spaces and caption' => ['![B](@media/my b.png "My caption")', 'line 1: the address has spaces, so the link appears as text. Write (<@media/my b.png> "My caption").'];
        yield 'parentheses in the name' => ['![B](@media/Screenshot (12).png)', 'line 1: the address has spaces, so the link appears as text. Write (<@media/Screenshot (12).png>).'];
        yield 'curly quotes' => ['![B](@media/b.png “My caption”)', 'line 1: the caption is not between straight quotes, so the link appears as text. Write (@media/b.png "My caption").'];
        yield 'quotes in a caption' => ['![B](@media/b.png "The "new" screen")', 'line 1: the caption has straight quotes inside, so the link appears as text. Write (@media/b.png "The “new” screen").'];
        yield 'title in a quote' => ['> [!warning] Cuidado', 'line 1: [!WARNING] appears as text. Write [!WARNING title="Title"] … [/WARNING], without the ">".'];
        yield 'callout of Obsidian' => ["> [!info] Aviso\n> texto", 'line 1: [!INFO] appears as text. Write [!NOTE title="Title"] … [/NOTE], without the ">".'];
        yield 'link of Obsidian' => ['Veja [[Página|nome]] e `[[ -f x ]]`', 'line 1: "[[Página|nome]]" appears as text. Write [Text](page.md).'];
        yield 'image of Obsidian' => ['![[telas/a b.png|300]]', 'line 1: "![[telas/a b.png|300]]" appears as text. Write ![Description](<@media/a b.png>).'];
        yield 'callout of Docusaurus' => ["Oi\n\n:::warning\ntexto\n:::", 'line 3: ":::warning" appears as text. Write [!WARNING] … [/WARNING].'];
        yield 'two titles' => ["# A\n\n# B\n\n# C", 'line 3: a page has only one title with "#". Write the others with "##", or the outline leaves them out.'];
        yield 'block of HTML' => ["<div>\ntexto\n</div>", 'line 1: "<div>" does not appear, because HTML is removed. The text next to it does not appear either. Leave only the text, or put it between backticks to show the tag.'];
        yield 'image in HTML' => ['a <img src="x.png">', 'line 1: "<img src="x.png">" does not appear, because HTML is removed. Write ![Description](@media/name.png).'];
        yield 'other extension' => ['[x](a.mdx)', 'broken link: a.mdx. The name of a page ends in ".md". Rename the file.'];
        yield 'order of Docusaurus' => ["---\nsidebar_position: 2\n---\n# A", '"sidebar_position" does nothing. Did you mean "order"?'];
        yield 'publish of Obsidian' => ["---\npublish: false\n---\n# A", '"publish" does nothing. To keep the page from the readers, use "draft: true".'];
        yield 'published in Obsidian' => ["---\npublish: true\n---\n# A", '"publish" does nothing. Every page is published, unless it has "draft: true".'];
        yield 'space in a link' => ['Veja [os prazos] (prazos.md)', 'line 1: [os prazos] is not a link. Remove the space between "]" and "(".'];
        yield 'text below a table' => ["| A | B |\n| - | - |\n| a | b |\nTexto", 'line 4: "Texto" is part of the table. Leave a blank line before it.'];
        yield 'list of Word' => ["• um", 'line 1: "•" does not start a list. Write "-" and a space.'];
        yield 'new icon' => ['[!ICON rotate-ccw-kye] [B](b.md)', 'line 1: there is no icon named "rotate-ccw-kye". Did you mean "rotate-ccw-key"?'];
        yield 'heading without space' => ["Oi\n\n##Férias", 'line 3: "##Férias" appears as text. Add a space after "##".'];
        yield 'list without space' => ["Itens:\n-caneta", 'line 2: "-caneta" appears as text. Add a space after "-".'];
        yield 'table without dashes' => ["| A | B |\n| a | b |", 'line 1: the table appears as text. Below its first line, add "| --- | --- |".'];
        yield 'bold with spaces' => ['Clique em ** Salvar ** já', 'line 1: "** Salvar **" appears as text. Remove the spaces beside "**", on the inside.'];
        yield 'line break' => ['Rua A<br>Centro', 'line 1: "<br>" does not appear, because HTML is removed. To break the line, end it with "\\".'];
        yield 'line break in a table' => ["| A |\n| - |\n| a<br>b |", 'line 3: "<br>" does not appear, because HTML is removed. A table cell has only one line.'];
        yield 'spaces in a phone' => ['[x](tel:+1 555 010 2030)', 'line 1: the address has spaces, so the link appears as text. Write (tel:+15550102030).'];
        yield 'area code in a phone' => ['[x](tel:(11) 5555-1234)', 'line 1: the address has spaces, so the link appears as text. Write (tel:1155551234).'];
        yield 'text after a phone' => ['[11 3333](tel:11 3333-4444) / (11) 2222-3333', 'line 1: the address has spaces, so the link appears as text. Write (tel:1133334444).'];
        yield 'table without dashes below a text' => ["Visitas:\n| A | B |\n| a | b |", 'line 2: the table appears as text. Below its first line, add "| --- | --- |".'];
        yield 'empty checkbox' => ["- [ ] Luz\n- [] Porta", 'line 2: "[]" does not make a checkbox. Write "- [ ] ".'];
        yield 'checkbox with spaces' => ['- [ x ] Luz', 'line 1: "[ x ]" does not make a checkbox. Write "- [x] ".'];
        yield 'checkbox without space' => ['-[ ] Luz', 'line 1: "-[ ]" does not make a checkbox. Write "- [ ] ".'];
        yield 'button without text' => ['[!BUTTON](a.md)', 'line 1: "!BUTTON" is the text of the link. Write [!BUTTON] [Text](…).'];
        yield 'button with its text' => ['[!BUTTON Comprar](a.md)', 'line 1: "!BUTTON Comprar" is the text of the link. Write [!BUTTON] [Comprar](…).'];
        yield 'table without dashes in a block' => ["[!NOTE]\n| A | B |\n| a | b |\n[/NOTE]", 'line 2: the table appears as text. Below its first line, add "| --- | --- |".'];
        yield 'table without dashes above a text' => ["| A | B |\n| a | b |\nFim", 'line 1: the table appears as text. Below its first line, add "| --- | --- |".'];
        yield 'checkbox of Word' => ["- [\u{A0}] Luz", "line 1: \"[\u{A0}]\" does not make a checkbox. Write \"- [ ] \", with a common space."];
        yield 'few dashes' => ["| A | B |\n| - |\n| a | b |", 'line 1: the table appears as text. Its second line must be "| --- | --- |".'];
        yield 'spaces in a site' => ['[x](https://a.b/Shared Documents/R.xlsx)', 'line 1: the address has spaces, so the link appears as text. Write (<https://a.b/Shared Documents/R.xlsx>).'];
        yield 'lost cell' => ["| A | B |\n| - | - |\n| a \\| b | c |\n| `ps | grep` | c |", 'line 4: the row has more cells than the header, so its end does not appear. To write "|" inside a cell, even in code, use "\|".'];
        yield 'backslash in a link' => ['[x](guia\\troca)', 'broken link: guia\\troca'];
        yield 'space at the end of a link' => ['[x](/manual/guia%20)', 'broken link: /manual/guia '];
        yield 'quotes in a value' => ["[!DETAILS title=\"Can I say \\\"no\\\"?\"]", 'line 1: [!DETAILS] appears as text. A value goes between straight double quotes, and cannot have others inside. In the text, use “these”.'];
        yield 'spaces and section' => ['[B](my b.md#top)', 'line 1: the address has spaces, so the link appears as text. Write (<my b.md#top>).'];
        yield 'word taken as HTML' => ['Type <name> and go.', 'line 1: "<name>" does not appear, because HTML is removed. To show it, put it between backticks.'];
        yield 'draft below the title' => ["# A\n\n---\ndraft: true\n---\n\ntext", 'line 4: "draft" does nothing here. The settings of a page only work at the start of the file, before any text.'];
        yield 'draft in Portuguese' => ["---\nrascunho: true\n---\n# A", '"rascunho" does nothing. Did you mean "draft"?'];
        yield 'link without file' => ['[x](nowhere-at-all)', 'broken link: nowhere-at-all'];
        yield 'address of the manual that does not exist' => ['[x](/manual/nowhere) [b](/manual/b) [home](/manual) [app](/painel) [app](../painel)', 'broken link: /manual/nowhere'];
        yield 'file of the computer' => ['![x](C:\\Users\\eu\\tela.png)', 'line 1: "C:\\Users\\eu\\tela.png" is on your computer, where readers cannot open it. Copy it to the folder of the images or of the files.'];
        yield 'items in automatic cards' => ["[!CARDS from=pages]\n- [B](b.md)\n[/CARDS]", 'line 1: what is between [!CARDS] and [/CARDS] does not appear, because from=pages creates the cards.'];
        yield 'unknown helper' => ["[P]({{ url('/p') }}) and `{{ url('/p') }}`", 'line 1: {{ url() }} appears as text. In a page, only route(), doc() and doc_public() work.'];
        yield 'mail' => ['[x](a@b.com)', 'broken link: a@b.com. Did you mean "mailto:a@b.com"?'];
        yield 'site' => ['[x](www.google.com)', 'broken link: www.google.com. Did you mean "https://www.google.com"?'];
        yield 'emoji as icon' => ["---\nicon: 📄\n---\n# A", 'there is no icon named "📄". The names are in https://lucide.dev/icons.'];
        yield 'slug and url' => ["---\nslug: a\nurl: c\n---\n# A", '"slug" does nothing together with "url", which already is the whole address.'];
        yield 'settings without end' => ["---\ntitle: A\n\ntext", 'the settings at the start of the page appear as text. Close them with a line that has only "---".'];
        yield 'middleware with the name of a facade' => ["---\nmiddleware: Auth\n---\n# A", 'there is no middleware named "Auth", so nobody can open the page.'];
    }

    public function test_a_file_that_is_almost_a_page_has_a_warning(): void {
        $this->writeDoc('index.md', '# I');
        $this->writeDoc('guia/chat.md.txt', '# C');
        config()->set('manual.files.path', 'arquivos/baixar');
        $this->writeDoc('arquivos/baixar/modelo.md.txt', '# C');

        $this->artisan('manual:build', ['--strict' => true])
            ->expectsOutputToContain('"guia/chat.md.txt" is not a page')
            ->doesntExpectOutputToContain('modelo.md.txt')
            ->assertFailed();
    }

    public function test_marks_that_are_right_have_no_warning(): void {
        $this->writeDoc('a.md', "# A\n\n- [x] (guia.md) feito\n- [ ] (https://a.b) falta\n\n· · ·\n\n\\[Texto\\] (guia.md) [a][docs] (https://a.b/c)\n\n[docs]: https://a.b\n\n#suporte e #42\n#FFFFFF e\n#PR-12\n-5 graus\n\\#Título\n\n2 ** 3 e **negrito** e `** x **`\n\n```\n##Oi\n-item\n```\n\n- a\n  -5\n\n| so uma linha |\n\n[!NOTE]\n| A | B |\n| - | - |\n| a | b |\n[/NOTE]\n\nv1.2.Final e 3.5\n\n- [ ] a\n- [X] b\n- `[]` c\n- \\[] d\n- [](https://a.b) e\n- [\\!BUTTON](https://a.b)\n\nQuem | quando\n| a |\nfim");
        $this->assertSame([], $this->warnings('a.md'));
    }

    public function test_a_configuration_that_stops_the_pages_has_a_warning(): void {
        config()->set('manual.middleware', ['web', 'throttle:60,1', 'atuh']);
        config()->set('manual.view', 'nao.existe');
        config()->set('manual.cache_store', 'rediss');
        config()->set('manual.edit_url', 'https://a.b/edit');
        config()->set('manual.theme.logo', 'img/nada.svg');
        config()->set('manual.theme.favicon', '@media/nada.ico');

        $this->assertSame([
            'there is no middleware named "atuh", so no page opens.',
            'there is no view named "nao.existe", so no page opens.',
            'there is no cache store named "rediss" in config/cache.php, so every page is built again in each visit.',
            '"edit_url" has no "{path}", so the button of every page opens the same address.',
            'missing image in "theme.logo", which must be inside "public": img/nada.svg',
            'missing image in "theme.favicon": @media/nada.ico',
        ], app(ConfigChecker::class)->warnings());
    }

    public function test_messages_name_the_file_to_fix(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('index.md', '# Antiga');
        app()->setLocale('pt_BR');
        $this->get('/manual')->assertNotFound()->assertSee('Há páginas fora das pastas de idioma')->assertDontSee('manual:init');

        $this->writeDoc('pt_BR/_includes/aviso.md', '[x](nada.md) ![i](@media/nada.png) [y](https://a.b/outra.md) [z](nao%20ha.md) [w](sem.md#parte)');
        $this->writeDoc('pt_BR/a.md', "[!INCLUDE file=\"aviso.md\"]\n\n[y](outra.md)");
        $this->writeDoc('pt_BR/novo/index.md', "---\nredirect_from: velho\n---\n# N");
        $this->writeDoc('pt_BR/novo/p.md', '# P');
        $this->writeDoc('en/velho/index.md', '# V');

        ManualLanguages::using('pt_BR', function (): void {
            $this->assertSame(['broken link in _includes/aviso.md: nada.md', 'broken link in _includes/aviso.md: nao ha.md', 'broken link in _includes/aviso.md: sem.md', 'broken link: outra.md', 'missing image in _includes/aviso.md: @media/nada.png'], $this->warnings('a.md'));
            $this->assertStringContainsString('leads to "en/velho/index.md"', $this->warnings('novo/index.md')[0]);
        });

        rename($this->docsPath . '/en/velho', $this->docsPath . '/en/novo');
        $this->writeDoc('en/novo/p.md', '# P');
        app()->setLocale('en');
        $this->get('/manual/velho/p')->assertRedirect('/manual/novo/p');
    }

    public function test_the_text_of_a_new_page_is_a_warning_until_it_is_written(): void {
        $this->artisan('manual:make', ['name' => 'a'])->assertSuccessful();
        $this->artisan('manual:make', ['name' => 'b', '--draft' => true])->assertSuccessful();

        $this->artisan('manual:build', ['--strict' => true])->expectsOutputToContain('a.md: the readers see')->doesntExpectOutputToContain('b.md: the readers see')->assertFailed();
        $this->get('/manual/a')->assertOk()->assertDontSee('the readers see');
    }

    public function test_blocks_with_names_in_portuguese_have_the_right_one(): void {
        $this->writeDoc('a.md', "# A\n\n[!ATENÇÃO]\nx\n[/ATENÇÃO]\n\n[!Dica]\ny\n[/Dica]\n\n[!AÇÃO]\n\n[!VIDEO](https://youtu.be/dQw4w9WgXcQ)\n\n[!NOTE](b.md) \\[!ATENÇÃO]\n\n`[!ATENÇÃO]` [!Ótimo texto](a.md)\n\n[!BOTÃO] [A](a.md)");

        $this->assertSame([
            'line 3: there is no block named [!ATENÇÃO]. Did you mean "[!WARNING]"?',
            'line 7: there is no block named [!DICA]. Did you mean "[!TIP]"?',
            'line 11: there is no block named [!AÇÃO].',
            'line 13: there is no block named [!VIDEO]. A video is written like an image: ![What it shows](https://youtu.be/dQw4w9WgXcQ).',
            'line 19: [!BOTÃO] appears as text. Did you mean "[!BUTTON]"?',
        ], array_values(array_filter($this->warnings('a.md'), fn(string $warning): bool => ! str_contains($warning, 'broken'))));
    }

    public function test_links_and_images_without_an_address_have_a_warning(): void {
        $this->writeDoc('a.md', "# A\n\n![Tela](@media/ \"Legenda\")\n\n![Login]() [Preços]()\n\n[!DICA] texto\n\n[!ATENÇÃO] [A](a.md)\n\n[](a.md) [b](#a)");

        $this->assertSame([
            'line 3: the image "Tela" has no file. Write ![Tela](@media/name.png).',
            'line 5: the image "Login" has no file. Write ![Login](@media/name.png).',
            'line 5: the link "Preços" leads nowhere. Write its address between "(" and ")".',
            'line 7: there is no block named [!DICA]. Did you mean "[!TIP]"?',
            'line 9: there is no block named [!ATENÇÃO]. Did you mean "[!WARNING]"?',
        ], $this->warnings('a.md'));
    }

    public function test_a_language_without_pages_is_only_not_translated(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# I');
        $this->artisan('manual:build', ['--strict' => true])->expectsOutputToContain('Not translated to "en": pt_BR/index.md')->assertSuccessful();
    }

    public function test_a_block_that_fails_does_not_hide_the_other_pages(): void {
        $views = $this->docsPath . '/_views';
        app('view')->prependNamespace('manual', $views);
        $this->files->ensureDirectoryExists($views . '/blocks');
        $this->files->put($views . '/blocks/falha.blade.php', '{{ $options["nada"] }}');
        $this->writeDoc('a.md', '[!FALHA]');
        $this->writeDoc('b.md', '[c](c.md)');

        $result = app(ManualRepository::class)->build();

        $this->assertStringContainsString('"a.md" cannot be shown: ', $result['errors'][0]->message);
        $this->assertArrayHasKey('b.md', $result['warnings']);
    }

    public function test_settings_that_do_nothing_have_a_warning(): void {
        $this->writeDoc('index.md', '# A');
        $this->artisan('manual:build', ['--strict' => true])->assertSuccessful();

        config()->set('manual.header', 'bars');
        config()->set('manual.heder', 'bar');
        config()->set('manual.theme.mode', 'black');
        config()->set('manual.theme.logo', '@media/logo.svg');
        config()->set('manual.theme.tokens', ['acent' => '#000', '--font' => 'x', 'minha-cor' => '#111', 'accent-2' => '#222']);
        config()->set('manual.page_actions', ['copy']);
        config()->set('manual.video_controls', ['speed', 'loop']);
        config()->set('manual.social', ['mastodon' => 'https://x.test', 'github' => 'https://github.com/x']);

        $this->assertSame([
            '"heder" does nothing. Did you mean "header"?',
            '"bars" does not exist in "header". Use split, bar.',
            '"black" does not exist in "theme.mode". Use auto, light, dark.',
            '"copy" does not exist in "page_actions". Use markdown, link, edit.',
            '"loop" does not exist in "video_controls". Use skip, volume, subtitles, speed, download, pip, fullscreen.',
            '"acent" does nothing in "theme.tokens". Did you mean "accent"?',
            '"--font" does nothing in "theme.tokens". Write the name in lower case and without the dashes at the start.',
            '"mastodon" does not appear in "social". Use github, linkedin, instagram, x, youtube, facebook, or a list with "label", "url" and "icon".',
            'missing image in "theme.logo": @media/logo.svg',
        ], app(ConfigChecker::class)->warnings());
        $this->artisan('manual:build', ['--strict' => true])->expectsOutputToContain('config/manual.php: "heder"')->assertFailed();
    }

    public function test_an_error_is_shown_in_the_address_of_the_page(): void {
        $this->writeDoc('v.md', "---\nurl: vendas\norder: x\n---\n# V");

        $this->get('/manual/vendas')->assertStatus(500);
    }

    public function test_a_missing_section_page_gets_the_right_command(): void {
        $this->writeDoc('index.md', '[x](novo/index.md)');
        $this->get('/manual')->assertSee('href="http://localhost/manual/novo/index"', false);
        $this->get('/manual/novo/index')->assertNotFound()->assertSee('manual:make novo/index');

        $this->writeDoc('novo/index.md', '# N');
        $this->get('/manual/novo/index')->assertRedirect('/manual/novo');
        $this->get('/manual/index')->assertRedirect('/manual');
    }

    public function test_strict_forgets_the_warnings_of_the_last_run(): void {
        $this->writeDoc('index.md', '[x](nada.md) ![i](@media/nada.png)');
        $this->assertSame(1, Artisan::call('manual:build', ['--strict' => true]));
        $this->writeDoc('index.md', '# Certo');
        $this->assertSame(0, Artisan::call('manual:build', ['--strict' => true]));
    }
}
