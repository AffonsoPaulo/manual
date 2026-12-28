<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\Suggestion;
use ServeraCloud\Manual\Support\Video;
use ServeraCloud\Manual\Tests\TestCase;

/**
 * What helps whoever writes the manual: messages, drafts, old addresses, included files and the blocks for text.
 */
final class WritingTest extends TestCase {
    /**
     * @return list<string>
     */
    private function warnings(string $page): array {
        return app(ManualRepository::class)->build()['warnings'][$page] ?? [];
    }

    private function html(string $markdown): string {
        $this->writeDoc('index.md', $markdown);

        return app(ManualRepository::class)->page('')->html;
    }

    public function test_warnings_suggest_what_the_author_meant(): void {
        $this->writeImage('Telas/Login.png');
        $this->writeDoc('1.guia/2.instalação.md', "# I\n\n## Passo a passo");
        $this->writeDoc('guia/a.md', "---\ntitel: A\norde: 2\nautor: eu\n---\n# A\n\n[x](instalacao.md) [y](instalação.md#passo-a-pasos) [z](/instalação.md) [w](nada-parecido.md)\n\n![](@image/login.png)\n\n[!CARDS colums=2 from=page]\n\n[!CARD]\n\n[!HERO big=1]\na\n[/HERO]\n\n[!NOTE] Texto na mesma linha\n\n> [!TIP]\n> certo");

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
            'missing image: @image/login.png. Did you mean "@image/Telas/Login.png"?',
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
        $this->artisan('manual:build')->expectsOutputToContain('index.md: broken link: nada.md')->assertSuccessful();
        $this->artisan('manual:build --strict')->expectsOutputToContain('are errors')->assertFailed();
    }

    public function test_the_page_shows_its_warnings_only_while_debugging(): void {
        $this->writeDoc('index.md', "# A\n\n[b](nada.md)\n\n[!XYZ]");
        $html = $this->get('/manual')->assertSee('2 pontos para revisar nesta página')->assertSee('there is no block named [!XYZ].')->getContent();
        $this->assertMatchesRegularExpression('/<body\s+data-debug="[0-9a-f]{32}"/', $html);
        $this->assertSame($html, $this->get('/manual')->getContent());

        $this->writeDoc('index.md', "# A\n\n[b](nada.md)\n\n[!XYZ] outro");
        $this->assertNotSame($this->version($html), $this->version((string) $this->get('/manual')->getContent()));

        config()->set('app.debug', false);
        $this->get('/manual')->assertDontSee('revisar')->assertDontSee('data-debug', false);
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

    public function test_the_video_block(): void {
        $html = $this->html("[!VIDEO url=\"https://youtu.be/dQw4w9WgXcQ\" title=\"Um passeio\"]\n\n[!VIDEO url=/a.mp4 title=b]\n\n[!VIDEO url=\"javascript:alert(1)\"]");

        $this->assertStringContainsString('<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" title="Um passeio"', $html);
        $this->assertStringContainsString('<video src="/a.mp4" title="b" controls', $html);
        $this->assertStringNotContainsString('javascript', $html);
        $this->assertCount(1, $this->warnings('index.md'));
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

        foreach (["url: financeiro\nmiddleware: auth\n---\n[!INCLUDE file=nada.md]", "url: 'financeiro' # novo\nmiddleware: auth\norder: primeira\n---\nx", "slug: financeiro\nmiddleware: auth\ntitle: a: b\n---\nx"] as $settings) {
            $this->writeDoc('en/money.md', "---\n" . $settings);
            $response = $this->getJson('/manual/financeiro')->assertDontSee('Segredo');
            $this->assertContains($response->getStatusCode(), [401, 403, 500]);
        }
    }

    public function test_the_size_of_a_page_counts_what_is_added_to_the_included_text(): void {
        $this->writeDoc('_includes/a.md', str_repeat("a\n", 40_000));
        $this->writeDoc('a.md', str_repeat('>', 90) . ' [!INCLUDE file=a.md]');
        $this->writeDoc('b.md', str_repeat("a\n", 60_000));

        $this->assertCount(2, app(ManualRepository::class)->build()['errors']);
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
            'line 12: "outlin" does not exist in [!BUTTON]. Did you mean "outline"?',
            'line 14: there is no block named [!CALLOUT].',
        ], $this->warnings('a.md'));
        $this->get('/manual/a')->assertOk();
    }

    public function test_old_addresses_are_read_as_people_write_them(): void {
        $this->writeDoc('novo.md', "---\nredirect_from: [guia/velho.md, /manual/antigo, 'https://x.test/manual/Guia%20A?b=1', 2024]\n---\n# N");

        foreach (['guia/velho', 'antigo', 'Guia%20A', '2024'] as $address) {
            $this->get('/manual/' . $address)->assertRedirect('/manual/novo');
        }

        // YAML turns the date into a number of seconds.
        $this->writeDoc('novo.md', "---\nredirect_from: 2024-01-01\n---\n# N");
        $this->get('/manual/novo')->assertStatus(500)->assertSee('need quotes');
    }

    public function test_a_page_of_another_language_comes_before_an_old_address(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/novo.md', "---\nredirect_from: velho\n---\n# N");
        $this->writeDoc('en/velho.md', '# Old');

        $this->get('/manual/velho')->assertOk()->assertSee('Old');
        $this->assertStringContainsString('that address leads to "velho.md"', $this->warnings('novo.md')[0]);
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
        $this->writeDoc('index.md', '[x](nada.md)');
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
