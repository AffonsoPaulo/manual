<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Checks\ConfigChecker;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Support\EditorLink;
use AffonsoPaulo\Manual\Support\ManualLanguages;
use AffonsoPaulo\Manual\Support\PageProblem;
use AffonsoPaulo\Manual\Support\Suggestion;
use AffonsoPaulo\Manual\Support\Video;
use AffonsoPaulo\Manual\Tests\TestCase;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What helps whoever writes the manual: messages, drafts, old addresses, included files and the blocks for text.
 */
final class WritingTest extends TestCase {
    /**
     * @return list<string>
     */
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);
        $app['router']->get('/manual/api', fn(): string => 'x');
    }

    private function warnings(string $page): array {
        // The line of a link has a test of its own.
        return preg_replace('/^(broken link|missing image|missing file) in line \d+:/', '$1:', app(ManualRepository::class)->build()['warnings'][$page] ?? []);
    }

    private function html(string $markdown): string {
        $this->writeDoc('index.md', $markdown);

        return app(ManualRepository::class)->page('')->html;
    }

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

    public function test_an_application_view_decides_the_options_of_its_block(): void {
        $views = $this->docsPath . '/_views/blocks';
        mkdir($views, 0755, true);
        file_put_contents($views . '/hero.blade.php', '<b>{{ $options["big"] }}</b>');
        app('view')->prependNamespace('manual', dirname($views));

        $this->assertStringContainsString('<b>1</b>', $this->html("[!HERO big=1]\na\n[/HERO]"));
        $this->assertSame([], $this->warnings('index.md'));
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

    public function test_the_manual_can_have_its_own_favicon(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual')->assertDontSee('rel="icon"', false);

        config()->set('manual.theme.favicon', '@media/icone.svg');
        $this->get('/manual')->assertSee('<link rel="icon" href="http://localhost/manual/_media/icone.svg">', false);
        $this->get('/manual/nada')->assertNotFound()->assertSee('rel="icon"', false);

        config()->set('manual.theme.favicon', 'img/x.png');
        $this->get('/manual')->assertSee('<link rel="icon" href="http://localhost/img/x.png">', false);
    }

    public function test_the_favicon_can_have_an_image_for_each_place(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual/_manual/manifest.webmanifest')->assertNotFound();
        config()->set('manual.theme.favicon', ['ico' => 'f.ico', 'svg' => 'https://x.test/f.svg', 'apple-touch' => 'a.png']);

        $this->get('/manual')
            ->assertSee('<link rel="icon" sizes="32x32" href="http://localhost/f.ico">', false)
            ->assertSee('<link rel="icon" type="image/svg+xml" href="https://x.test/f.svg">', false)
            ->assertSee('<link rel="apple-touch-icon" href="http://localhost/a.png">', false)
            ->assertDontSee('rel="manifest"', false);

        config()->set('manual.site_title', 'Ajuda');
        config()->set('manual.theme.favicon', ['icon-192' => '@media/i.png', 'icon-mask' => 'm.png', 'aple' => 'x']);
        $this->get('/manual')->assertSee('<link rel="manifest" href="http://localhost/manual/_manual/manifest.webmanifest" crossorigin="use-credentials">', false);
        $this->get('/manual/_manual/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->assertExactJson([
            'name' => 'Ajuda', 'short_name' => 'Ajuda', 'start_url' => 'http://localhost/manual', 'scope' => 'http://localhost/manual', 'display' => 'standalone',
            'icons' => [
                ['src' => 'http://localhost/manual/_media/i.png', 'sizes' => '192x192', 'purpose' => 'any'],
                ['src' => 'http://localhost/m.png', 'sizes' => '512x512', 'purpose' => 'maskable'],
            ],
        ]);

        $warnings = app(ConfigChecker::class)->warnings();
        $this->assertContains('"aple" does not exist in "theme.favicon". Use ico, png, svg, apple-touch, icon-192, icon-512, icon-mask.', $warnings);
        $this->assertContains('missing image in "theme.favicon.icon-192": @media/i.png', $warnings);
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

    /**
     * @return list<string>
     */
    private function warningsWithLines(string $page): array {
        return app(ManualRepository::class)->build()['warnings'][$page] ?? [];
    }

    private function version(string $html): string {
        preg_match('/data-debug="(\w+)"/', $html, $matches);

        return $matches[1] ?? '';
    }

    public function test_not_found_tells_how_to_create_the_page_only_while_debugging(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual/guia/primeiros-passos')->assertNotFound()->assertSee('php artisan manual:make guia/primeiros-passos');
        $this->get('/manual/a;rm%20-rf')->assertNotFound()->assertDontSee('manual:make');

        config()->set('app.debug', false);
        $this->get('/manual/guia/primeiros-passos')->assertNotFound()->assertDontSee('manual:make');
    }

    public function test_a_draft_only_exists_while_debugging(): void {
        $this->writeDoc('index.md', "# A\n\n[r](guia/r.md)\n\n[!CARDS from=recent]");
        $this->writeDoc('guia/index.md', '# Guia');
        $this->writeDoc('guia/r.md', "---\ndraft: true\nupdated: 2026-01-01\nredirect_from: velho\n---\n# Segredinho");

        $this->get('/manual/guia/r')->assertOk()->assertSee('Rascunho: esta página');
        $this->get('/manual')->assertSee('Segredinho')->assertDontSee('Rascunho: esta página');
        $this->assertSame(['link to a draft, which will not work after publishing: guia/r.md'], $this->warnings('index.md'));
        $this->artisan('manual:build')->expectsOutputToContain('Draft, which only appears while APP_DEBUG is on: guia/r.md');

        config()->set('app.debug', false);
        $this->get('/manual/guia/r')->assertNotFound()->assertDontSee('Segredinho');
        $this->get('/manual/velho')->assertNotFound();
        $this->get('/manual')->assertDontSee('Segredinho');
        $this->get('/manual/guia')->assertDontSee('Segredinho');
        $this->getJson('/manual/_manual/search.json')->assertDontSee('Segredinho');
        $this->assertSame(['broken link: guia/r.md'], $this->warnings('index.md'));
    }

    public function test_the_middleware_of_a_draft_still_protects_its_section(): void {
        config()->set('app.debug', false);
        $this->writeDoc('index.md', '# A');
        $this->writeDoc('notas/index.md', "---\ndraft: true\nmiddleware: auth\n---\n# Notas");
        $this->writeDoc('notas/b.md', '# Segredo');

        $this->getJson('/manual/notas/b')->assertUnauthorized();
    }

    public function test_a_translation_in_draft_shows_the_page_of_the_other_language(): void {
        config()->set(['manual.languages' => ['pt_BR', 'en'], 'app.debug' => false]);
        $this->writeDoc('pt_BR/a.md', "---\ndraft: true\n---\n# Rascunhado");
        $this->writeDoc('en/a.md', '# Finished');

        $this->get('/manual/a')->assertOk()->assertSee('Finished')->assertDontSee('Rascunhado');
        config()->set('app.debug', true);
        $this->get('/manual/a')->assertSee('Rascunhado');
    }

    public function test_make_creates_a_draft(): void {
        $this->artisan('manual:make', ['name' => 'a', '--draft' => true])->assertSuccessful();

        $this->assertStringContainsString("draft: true\n", $this->readDoc('a.md'));
        $this->get('/manual/a')->assertSee('Rascunho');
    }

    public function test_an_old_address_leads_to_the_page(): void {
        $this->writeDoc('novo/a.md', "---\nredirect_from: [/velho/a/, 2024, ação]\n---\n# A");
        $this->writeDoc('z.md', "---\nredirect_from: [z, novo/a, velho/a]\n---\n# B");

        foreach (['velho/a', '2024', 'a%C3%A7%C3%A3o'] as $old) {
            $this->get('/manual/' . $old)->assertRedirect('/manual/novo/a');
        }

        $this->assertSame([], $this->warnings('novo/a.md'));
        $warnings = $this->warnings('z.md');
        $this->assertStringContainsString('"redirect_from: z" is the current address', $warnings[0]);
        $this->assertStringContainsString('"redirect_from: novo/a" does nothing, because that address leads to "novo/a.md"', $warnings[1]);
    }

    #[DataProvider('invalidOldAddresses')]
    public function test_an_invalid_old_address_is_an_error(string $value): void {
        $this->writeDoc('a.md', "---\nredirect_from: $value\n---\n# A");
        $this->assertStringContainsString('redirect_from', app(ManualRepository::class)->build()['errors'][0]->message);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidOldAddresses(): iterable {
        yield 'root' => ['/'];
        yield 'empty' => ["['a', '']"];
        yield 'object' => ['[{a: b}]'];
    }

    public function test_an_old_address_runs_the_middleware_of_the_page(): void {
        Gate::define('notas', fn(GenericUser $user): bool => $user->getAuthIdentifier() === 1);
        $this->writeDoc('index.md', '# A');
        $this->writeDoc('notas/index.md', "---\nmiddleware: [auth, can:notas]\nredirect_from: velho\n---\n# Notas");

        $this->getJson('/manual/velho')->assertUnauthorized();
        $this->actingAs(new GenericUser(['id' => 2]))->get('/manual/velho')->assertForbidden();
        $this->actingAs(new GenericUser(['id' => 1]))->get('/manual/velho')->assertRedirect('/manual/notas');
    }

    public function test_an_included_file_is_part_of_the_page(): void {
        $this->writeDoc('_includes/aviso.md', "---\ntitle: x\n---\n## Antes de começar\n\n[!WARNING]\nFaça um backup. [b](b.md)\n[/WARNING]\n");
        $this->writeDoc('_includes/curto.md', "um\n\ndois");
        $this->writeDoc('b.md', '# B');
        $this->writeDoc('a.md', "---\norder: 1\n---\n# A\ntexto\n[!INCLUDE file=\"aviso\"]\nfim\n\n- [!INCLUDE file=aviso.md]\n- item\n\n```md\n[!INCLUDE file=\"aviso.md\"]\n```\n\n[!XYZ]\n\n> antes\n> [!INCLUDE file=curto.md]\n\n[x](nada.md)");

        $page = app(ManualRepository::class)->page('a');
        $this->assertSame(['antes-de-comecar', 'antes-de-comecar-2'], array_column(array_slice($page->document->headings, 1), 'anchor'));
        $this->assertSame(2, substr_count($page->html, 'manual-callout-warning'));
        $this->assertMatchesRegularExpression('~<blockquote>\s*<p>antes</p>\s*<p>um</p>\s*<p>dois</p>\s*</blockquote>~', $page->html);
        $this->assertMatchesRegularExpression('~<li>\s*<h2 id="antes-de-comecar-2">.*?</li>\s*<li>\s*(?:<p>)?item~s', $page->html);
        $this->assertStringContainsString('<p>texto</p>', $page->html);
        $this->assertStringContainsString('<p>fim</p>', $page->html);
        $this->assertStringContainsString('[!INCLUDE file=&quot;aviso.md&quot;]', str_replace('"', '&quot;', $page->html));
        $this->getJson('/manual/_manual/search.json')->assertSee('um backup');
        $this->get('/manual/_includes/aviso')->assertNotFound();
        $this->assertSame(['line 16: there is no block named [!XYZ].', 'broken link: nada.md'], $this->warnings('a.md'));

        $this->writeDoc('_includes/aviso.md', "Mudou\n\n[!XYZ]");
        $this->assertStringContainsString('Mudou', app(ManualRepository::class)->page('a')->html);
        $this->assertSame('_includes/aviso.md: there is no block named [!XYZ].', $this->warnings('a.md')[0]);
    }

    #[DataProvider('invalidIncludes')]
    public function test_only_files_of_the_folder_are_included(string $file, string $message): void {
        $this->writeDoc('segredo.md', "# Página\n\nSegredo");
        $this->writeDoc('_includes/restrito.md', "---\nmiddleware: auth\n---\nSegredo");
        $this->writeDoc('_includes/grande.md', str_repeat('texto ', 100000));
        $this->writeDoc('a.md', "# A\n\n[!INCLUDE file=\"$file\"]\n\n[!INCLUDE file=\"$file\"]");

        $this->assertStringContainsString($message, app(ManualRepository::class)->build()['errors'][0]->message);
        $this->get('/manual/a')->assertStatus(500)->assertDontSee('Segredo');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidIncludes(): iterable {
        yield 'outside the folder' => ['../segredo.md', 'needs the name of a file'];
        yield 'outside, with backslashes' => ['x\\..\\..\\segredo.md', 'needs the name of a file'];
        yield 'absolute' => ['C:/segredo.md', 'needs the name of a file'];
        yield 'from the root' => ['/etc/passwd', 'needs the name of a file'];
        yield 'nothing' => ['', 'needs the name of a file'];
        yield 'missing' => ['nada.md', 'does not exist'];
        yield 'restricted' => ['restrito.md', 'cannot have a "middleware"'];
        yield 'too long' => ['grande.md', 'too long'];
    }

    public function test_an_included_file_does_not_include_another(): void {
        $this->writeDoc('_includes/a.md', "Texto\n\n[!INCLUDE file=a.md]");
        $this->writeDoc('index.md', "# A\n\n[!INCLUDE file=a.md]");

        $this->assertSame(['_includes/a.md: a file that is included cannot include another one.'], $this->warnings('index.md'));
    }

    public function test_included_files_follow_the_language_and_then_the_shared_folder(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('_includes/a.md', 'Compartilhado');
        $this->writeDoc('_includes/b.md', 'Shared');
        $this->writeDoc('en/_includes/a.md', "Own\n\n## Título de lá");
        $this->writeDoc('en/index.md', "# E\n\n[!INCLUDE file=a.md]\n\n[!INCLUDE file=b.md]");
        $this->writeDoc('en/so.md', "# E\n\n[!INCLUDE file=a.md]");
        $this->writeDoc('pt_BR/index.md', "# P\n\n[!INCLUDE file=a.md] \n\n[x](so.md#titulo-de-la)");

        $this->get('/manual')->assertSee('Compartilhado');
        $this->withCookie('manual_language', 'en')->get('/manual')->assertSee('Own')->assertSee('Shared')->assertDontSee('Compartilhado');
        $this->assertSame([], $this->buildWarnings('broken link'));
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

    #[DataProvider('videos')]
    public function test_videos(string $url, ?string $expected): void {
        $this->assertSame($expected, Video::from($url)?->url);
    }

    /**
     * @return iterable<array{string, string|null}>
     */
    public static function videos(): iterable {
        yield ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=x&t=1m5s', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=65'];
        yield ['https://youtu.be/dQw4w9WgXcQ?t=42', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=42'];
        yield ['http://m.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'];
        yield ['https://vimeo.com/76979871/abc123', 'https://player.vimeo.com/video/76979871?h=abc123'];
        yield ['https://player.vimeo.com/video/76979871', 'https://player.vimeo.com/video/76979871'];
        yield ['/videos/tour.mp4', '/videos/tour.mp4'];
        yield ['https://cdn.example.com/a.webm?x=1', 'https://cdn.example.com/a.webm?x=1'];
        yield ['tour.mp4', null];
        yield ['https://www.youtube.com/watch?v[]=a', null];
        yield ['https://youtu.be/"><script>', null];
        yield ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null];
        yield ['javascript:alert(1)//a.mp4', null];
        yield ['data:video/mp4;base64,AA/a.mp4', null];
        yield ['https://example.com/page', null];
        yield ['http:///', null];
        yield ['', null];
    }

    public function test_a_video_is_written_like_an_image(): void {
        $html = $this->html("![Um passeio](https://youtu.be/dQw4w9WgXcQ?t=5 \"Legenda\")\n\n![b](/a.mp4)\n\n- ![c](/c.webm)\n\n| V |\n|---|\n| ![d](/d.mp4) |\n\nVeja ![e](/e.mp4) aqui\n\n![f](/f.png)");

        $this->assertMatchesRegularExpression('~<figure><div class="manual-video">\s*<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ\?start=5" title="Um passeio".*?</div>\s*<figcaption>Legenda</figcaption></figure>~s', $html);

        foreach (['<video src="/a.mp4" title="b" controls', '<video src="/c.webm" title="c"', '<video src="/d.mp4" title="d"', 'Veja <a href="/e.mp4">e</a> aqui', '<img src="/f.png" alt="f"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertSame(['line 11: the video "e" appears as a link, because it is not alone. Leave a blank line before and after it.'], $this->warnings('index.md'));
    }

    public function test_a_mistake_in_a_video_has_a_warning(): void {
        $this->writeDoc('_media/a.mp4', 'x');
        $this->writeDoc('a.md', "![](@media/a.mp4)\n\n![Canal](https://www.youtube.com/@canal)\n\n![V](@media/b.mp4)\n\n[!VIDEO url=\"@media/a.mp4\" title=\"Tour\"]\n\n[!VIDEO](https://youtu.be/dQw4w9WgXcQ)\n\n[!VÍDEO]\n\n![x](javascript:1/a.mp4)");

        $this->assertSame([
            'line 1: the video has no description, for those who cannot see it. Write ![What it shows](@media/a.mp4).',
            'line 3: "https://www.youtube.com/@canal" is not the address of a video. Copy the one of the page that plays it.',
            'line 7: there is no block named [!VIDEO]. A video is written like an image: ![Tour](@media/a.mp4).',
            'line 9: there is no block named [!VIDEO]. A video is written like an image: ![What it shows](https://youtu.be/dQw4w9WgXcQ).',
            'line 11: there is no block named [!VIDEO]. A video is written like an image: ![What it shows](@media/tour.mp4).',
            'missing video in line 1: @media/a.mp4. The file exists, but what is inside it does not match its extension, or the extension is not in "media.extensions".',
            'missing video in line 5: @media/b.mp4. Did you mean "@media/a.mp4"?',
        ], $this->warnings('a.md'));
        $this->assertStringNotContainsString('javascript', app(ManualRepository::class)->page('a')->html);
    }

    public function test_a_video_among_other_things(): void {
        $this->writeDoc('b.md', '# B');
        $html = $this->html("| ![a](/a.mp4) | x |\n|---|---|\n\n- ![b](/b.mp4)\n  - sub\n\n[![c](/c.mp4)](/c.mp4)\n\n![d](https://cdn.test/d.png?src=a.mp4)\n\n[!CARDS]\n- ![e](/e.mp4) [Outra](b.md) Texto\n[/CARDS]");

        foreach (['<video src="/a.mp4"', '<video src="/b.mp4"', '<a href="/c.mp4">c</a>', '<img src="https://cdn.test/d.png?src=a.mp4"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringNotContainsString('e.mp4', $html);
        $this->assertMatchesRegularExpression('~href="http://localhost/manual/b".*?Outra.*?Texto~s', $html);
        $this->assertSame([
            'line 7: the video "c" appears as a link. Remove the link around it to show the player.',
            'line 12: the video "e" does not appear, because a card has a link and shows only images. Put it outside [!CARDS].',
        ], $this->warnings('index.md'));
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

    public function test_an_error_in_a_page_does_not_open_its_translation(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/financas.md', "---\nurl: financeiro\n---\nSegredo");

        foreach (["url: financeiro\nmiddleware: auth\n---\n[!INCLUDE file=nada.md]", "url: 'financeiro' # novo\nmiddleware: auth\norder: primeira\n---\nx", "slug: financeiro\nmiddleware: auth\ntitle: a: b\n---\nx", "url: financeiro\nmiddleware: auth\ntitle: a: b\n---\n```\nurl: outra\n```", "\"url\": financeiro\nniddlewere: auth\n---\nx", "url: financeiro\nmiddleware: auth\n\nurl: outra", "url: >\n  financeiro\nmiddleware: auth\norder: x\n---\nx", "{url: financeiro, middleware: auth, order: x}\n---\nx", "{url: financeiro, middleware: auth, order: x\n---\nx", "url: \"finan\\u0063eiro\"\nmiddleware: auth\norder: x\n---\nx", "url:\n  financeiro\nmiddleware: auth\ntitle: [x\n---\nx", "url: >\n\n  financeiro\nmiddleware: auth\ntitle: [x\n---\nx"] as $settings) {
            $this->writeDoc('en/money.md', "---\n" . $settings);
            $response = $this->getJson('/manual/financeiro')->assertDontSee('Segredo');
            $this->assertContains($response->getStatusCode(), [401, 403, 500]);
        }
    }

    public function test_the_size_of_a_page_counts_what_is_added_to_the_included_text(): void {
        $this->writeDoc('_includes/a.md', str_repeat("a\n", 40_000));
        $this->writeDoc('a.md', str_repeat('>', 90) . ' [!INCLUDE file=a.md]');
        $this->writeDoc('b.md', str_repeat("a\n", 60_000));

        $this->writeDoc('c.md', str_repeat("a\r", 60_000));

        $this->assertCount(3, app(ManualRepository::class)->build()['errors']);
        $this->assertLessThan(120 * 1024 * 1024, memory_get_peak_usage());
    }

    public function test_a_draft_does_not_break_the_manual(): void {
        $this->writeDoc('index.md', "[r]({{ doc('r') }})");
        $this->writeDoc('ok.md', "---\nkey: ok\n---\n# Ok");
        $this->writeDoc('r.md', "---\nkey: r\ndraft: true\n---\n[!INCLUDE file=falta.md]");
        $this->writeDoc('_includes/falta.md', 'x');

        $this->assertSame(['link to a draft, which takes this page down after publishing: r.md'], $this->warnings('index.md'));

        $this->writeDoc('index.md', "[ok]({{ doc('ok') }})");
        unlink($this->docsPath . '/_includes/falta.md');
        config()->set('app.debug', false);
        $this->assertSame([], app(ManualRepository::class)->build()['errors']);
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

    public function test_old_addresses_are_read_as_people_write_them(): void {
        $this->writeDoc('novo.md', "---\nredirect_from: [guia/velho.md, /manual/antigo, 'https://x.test/manual/Guia%20A?b=1', 2024]\n---\n# N");

        foreach (['guia/velho', 'antigo', 'Guia%20A', '2024'] as $address) {
            $this->get('/manual/' . $address)->assertRedirect('/manual/novo');
        }

        // YAML turns the date into a number of seconds, and drops the last zero.
        foreach (['2024-01-01', '1.10', '[2.0]'] as $value) {
            $this->writeDoc('novo.md', "---\nredirect_from: $value\n---\n# N");
            $this->get('/manual/novo')->assertStatus(500)->assertSee('need quotes');
        }

        $this->writeDoc('novo.md', "---\nredirect_from: [velho/index.md, 1.guia/2.intro.md]\n---\n# N");
        $this->get('/manual/velho')->assertRedirect('/manual/novo');
        $this->get('/manual/guia/intro')->assertRedirect('/manual/novo');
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

    public function test_a_renamed_folder_keeps_the_links_to_its_pages(): void {
        $this->writeDoc('pedidos/index.md', "---\nredirect_from: [compras, antigo/compras]\n---\n# P");
        $this->writeDoc('pedidos/rastrear.md', '# R');
        $this->writeDoc('pedidos/dentro/index.md', "---\nmiddleware: auth\n---\n# D");
        $this->writeDoc('outra.md', "---\nredirect_from: compras/outra\n---\n# O");
        $this->writeDoc('a.md', '[a](/manual/compras/rastrear) [b](/manual/compras/nada)');

        $this->get('/manual/compras')->assertRedirect('/manual/pedidos');
        $this->get('/manual/compras/index')->assertRedirect('/manual/pedidos');
        $this->get('/manual/compras/rastrear')->assertRedirect('/manual/pedidos/rastrear');
        $this->get('/manual/antigo/compras/rastrear')->assertRedirect('/manual/pedidos/rastrear');
        $this->get('/manual/compras/outra')->assertRedirect('/manual/outra');
        $this->get('/manual/compras/nada')->assertNotFound();
        $this->writeDoc('curto/index.md', "---\nslug: outro\nredirect_from: longo\n---\n# C");
        $this->writeDoc('curto/novo.md', "---\nredirect_from: curto/velho\n---\n# N");
        $this->get('/manual/longo/novo')->assertRedirect('/manual/curto/novo');
        $this->get('/manual/longo/velho')->assertRedirect('/manual/curto/novo');
        $this->writeDoc('volta/index.md', "---\nredirect_from: [volta/x, volta]\n---\n# V");
        $this->get('/manual/volta/x/x/x')->assertNotFound();
        $this->assertStringNotContainsString('pedidos/dentro', (string) $this->get('/manual/compras/dentro')->headers->get('Location'));
        $this->assertSame(['broken link: /manual/compras/nada'], $this->warnings('a.md'));
    }

    public function test_spaces_copied_from_other_programs_work(): void {
        $this->writeDoc('a.md', "---\ntitle:\u{A0}Oi\n---\n##\u{A0}Parte\n\n-\u{A0}item");
        $this->get('/manual/a')->assertOk()->assertSee('<h1', false)->assertSee('id="parte"', false)->assertSee('<li>item</li>', false);

        $this->writeDoc('a.md', mb_convert_encoding("##\u{A0}Seção\n\n> -\u{A0}item", 'Windows-1252', 'UTF-8'));
        $this->get('/manual/a')->assertSee('>Seção</h2>', false)->assertSee('<li>item</li>', false);

        $this->writeDoc('a.md', "---\nmiddleware:\u{A0}auth\n---\n# A");
        $this->assertNotSame(200, $this->get('/manual/a')->getStatusCode());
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

    public function test_a_folder_moved_into_itself_does_not_redirect_forever(): void {
        $this->writeDoc('guia/antigo/index.md', "---\nredirect_from: guia\n---\n# G");
        $this->writeDoc('guia/antigo/a.md', '# A');
        $this->writeDoc('b/index.md', "---\nredirect_from: c\n---\n# B");
        $this->writeDoc('c/d/index.md', "---\nredirect_from: b\n---\n# D");

        $this->get('/manual/guia/a')->assertRedirect('/manual/guia/antigo/a');
        $this->get('/manual/guia/nada')->assertNotFound();
        $this->get('/manual/c/nada')->assertNotFound();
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

    public function test_a_link_to_the_old_name_of_a_page_suggests_the_new_one(): void {
        $this->writeDoc('guia/2.atendimento.md', "---\nredirect_from: guia/chat\n---\n# A");
        $this->writeDoc('guia/a.md', '[x](chat.md)');

        $this->assertSame(['broken link: chat.md. Did you mean "atendimento.md"?'], $this->warnings('guia/a.md'));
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

    public function test_a_readme_may_be_the_page_of_its_folder(): void {
        $this->writeDoc('x/README.md', '# X');
        $this->writeDoc('y/index.md', '# Y');
        $this->writeDoc('y/README.md', '# Z');

        $this->assertSame(['to make this the page of its folder, rename it to "index.md".'], $this->warnings('x/README.md'));
        $this->assertSame([], $this->warnings('y/README.md'));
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

    public function test_an_old_address_in_one_language_is_enough(): void {
        config()->set('manual.languages', ['en', 'pt_BR']);
        // The section moved in one file, and then the page in another one. The position may differ.
        $this->writeDoc('en/1.refunds/index.md', '# Refunds');
        $this->writeDoc('pt_BR/refunds/index.md', "---\nredirect_from: returns\n---\n# Reembolsos");
        $this->writeDoc('en/1.refunds/receive.md', "---\nredirect_from: refunds/accept\n---\n# Receive\n\n[Old](accept.md) [older](/manual/returns/accept)");
        $this->writeDoc('pt_BR/refunds/receive.md', '# Receber');

        foreach (['en', 'pt_BR'] as $language) {
            foreach (['returns/accept', 'refunds/accept'] as $address) {
                app()->forgetScopedInstances();
                $this->get('/manual/' . $address . '?manual_language=' . $language)->assertRedirect();
                $this->get('/manual/' . $address)->assertRedirect('/manual/refunds/receive');
            }
        }

        $this->artisan('manual:build')->expectsOutputToContain('broken link in line 6: accept.md. Did you mean "receive.md"?')->doesntExpectOutputToContain('does nothing')->doesntExpectOutputToContain('returns/accept')->assertSuccessful();
    }

    public function test_the_text_of_a_new_page_is_a_warning_until_it_is_written(): void {
        $this->artisan('manual:make', ['name' => 'a'])->assertSuccessful();
        $this->artisan('manual:make', ['name' => 'b', '--draft' => true])->assertSuccessful();

        $this->artisan('manual:build', ['--strict' => true])->expectsOutputToContain('a.md: the readers see')->doesntExpectOutputToContain('b.md: the readers see')->assertFailed();
        $this->get('/manual/a')->assertOk()->assertDontSee('the readers see');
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

    public function test_a_language_without_pages_is_only_not_translated(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# I');
        $this->artisan('manual:build', ['--strict' => true])->expectsOutputToContain('Not translated to "en": pt_BR/index.md')->assertSuccessful();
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

    public function test_a_replaced_image_has_its_new_size(): void {
        foreach ([10, 400] as $width) {
            foreach (['claro', 'escuro'] as $name) {
                $this->writeDoc("_media/$name.gif", 'GIF89a' . pack('v2', $width, 10) . str_repeat("\0", $width));
            }

            clearstatcache();
            $sizes[] = $this->html('![A](@media/claro.gif#dark=escuro.gif)');
        }

        $this->assertStringContainsString('width="400"', $sizes[1]);
    }

    public function test_an_error_is_shown_in_the_address_of_the_page(): void {
        $this->writeDoc('v.md', "---\nurl: vendas\norder: x\n---\n# V");

        $this->get('/manual/vendas')->assertStatus(500);
    }

    public function test_a_page_of_another_language_comes_before_an_old_address(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/novo.md', "---\nredirect_from: velho\n---\n# N");
        $this->writeDoc('en/velho.md', '# Old');

        $this->get('/manual/velho')->assertOk()->assertSee('Old');
        $this->assertStringContainsString('that address leads to "en/velho.md"', $this->warnings('novo.md')[0]);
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

    public function test_the_page_knows_when_its_cards_change(): void {
        $this->writeDoc('g/index.md', '# G');
        $this->writeDoc('g/a.md', "---\ndescription: um\n---\n# A");
        $before = app(ManualRepository::class)->page('g')->version;
        $this->writeDoc('g/a.md', "---\ndescription: dois\n---\n# A");
        $this->assertNotSame($before, app(ManualRepository::class)->page('g')->version);
    }
}
