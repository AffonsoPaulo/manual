<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Tests\TestCase;

final class DisplayOptionsTest extends TestCase {
    public function test_layout_options_reach_the_styles(): void {
        $this->writeDoc('index.md', '# Home');

        $this->get('/manual')->assertSeeInOrder(['data-header="split"', 'data-width="wide"', 'data-code="scroll"', 'data-table="scroll"'], false)->assertDontSee('data-animations', false);

        config()->set(['manual.header' => 'bar', 'manual.layout' => 'centered', 'manual.code_overflow' => 'wide', 'manual.table_overflow' => 'wide', 'manual.animations' => false]);

        $this->get('/manual')
            ->assertSeeInOrder(['data-header="bar"', 'data-width="centered"', 'data-code="wide"', 'data-table="wide"', 'data-animations="off"'], false)
            ->assertDontSee('manual-strip', false);
    }

    public function test_an_unknown_option_uses_the_default(): void {
        $this->writeDoc('index.md', '# Home');
        config()->set(['manual.header' => 'x" onload="alert(1)', 'manual.layout' => null]);

        $this->get('/manual')->assertOk()->assertSeeInOrder(['data-header="split"', 'data-width="wide"'], false)->assertDontSee('onload', false);
    }

    public function test_social_links_accept_known_networks_and_own_icons(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeImage('blog.png');
        config()->set('manual.social', [
            'github' => 'https://github.com/acme',
            'unknown' => 'https://unknown.test',
            'x' => null,
            ['label' => 'Blog', 'icon' => '@image/blog.png', 'url' => 'https://blog.test'],
            'news' => ['label' => 'Notícias', 'icon' => 'img/a(b).svg', 'url' => 'https://news.test'],
            ['label' => 'Contato', 'url' => 'https://contact.test'],
        ]);

        $html = (string) $this->get('/manual')->assertOk()
            ->assertSee('href="https://github.com/acme" target="_blank" rel="noopener"', false)
            ->assertSee('Notícias')
            ->assertSee('https://contact.test')
            ->assertDontSee('unknown.test')
            ->getContent();

        $this->assertMatchesRegularExpression('~manual-social-image-0:before\{-webkit-mask-image:url\("[^"]*/manual/_images/blog\.png[^"]*"\)~', $html);
        $this->assertStringContainsString('manual-social-image manual-social-image-news', $html);
        $this->assertStringContainsString('.manual-social-image-news:before{', $html);
    }

    public function test_the_logo_can_come_from_the_images_folder(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeImage('marca/logo.png');
        config()->set('manual.theme.logo', '@image/marca/logo.png');

        preg_match('~manual-brand[\s\S]*?<img[^>]+src="([^"]+)"~', (string) $this->get('/manual')->getContent(), $matches);

        $this->assertStringContainsString('/manual/_images/marca/logo.png', $matches[1] ?? '');
        $this->get(html_entity_decode($matches[1]))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_dates_are_shown_only_when_written(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('a.md', "---\npublished: 2026-02-03\nupdated: 2026-09-01\n---\n# A");
        $this->writeDoc('b.md', "---\npublished: 2026-02-03\nupdated: 2026-02-03\n---\n# B");
        $this->writeDoc('c.md', '# C');

        $this->get('/manual/a')->assertSee('datetime="2026-02-03"', false)->assertSee('datetime="2026-09-01"', false)->assertSee('1 de set de 2026');
        $this->assertSame(1, substr_count((string) $this->get('/manual/b')->getContent(), '<time'));
        $this->get('/manual/c')->assertDontSee('manual-dates', false);
    }

    /**
     * @param  list<string>  $shown
     */
    #[DataProvider('pageActions')]
    public function test_the_buttons_of_the_page_can_be_chosen(?array $config, string $field, array $shown): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('a.md', "---\ntitle: A\n{$field}---\n\nTexto <b>x</b>");
        config()->set('manual.edit_url', 'https://git.test/{path}');
        config()->set('app.debug', false); // A warning also has a link to the file.

        if ($config !== null) {
            config()->set('manual.page_actions', $config);
        }

        $html = (string) $this->get('/manual/a')->assertOk()->getContent();

        foreach (['markdown' => 'data-copy-page="markdown"', 'link' => 'data-copy-page="link"', 'edit' => 'href="https://git.test/a.md"'] as $action => $markup) {
            $this->assertSame(in_array($action, $shown, true), str_contains($html, $markup), $action);
        }

        $this->assertSame(in_array('markdown', $shown, true), str_contains($html, 'data-page-markdown'));
    }

    public static function pageActions(): iterable {
        yield 'default' => [null, '', ['markdown', 'link', 'edit']];
        yield 'configuration' => [['link'], '', ['link']];
        yield 'none' => [[], '', []];
        yield 'page wins' => [['link'], "page_actions: [edit]\n", ['edit']];
        yield 'none in the page' => [null, "page_actions: []\n", []];
    }

    public function test_a_comment_without_an_end_is_not_copied(): void {
        foreach (['1. ', '1) ', '- 2. ', '> ', ''] as $number => $start) {
            $this->writeDoc("p{$number}.md", "# P\n\nTexto.\n\n{$start}<!-- segredo\n\nmais");
            $this->get('/manual/p' . $number)->assertOk()->assertSee('data-page-markdown', false)->assertDontSee('segredo');
        }
    }

    public function test_the_copied_source_has_no_comments_of_the_author(): void {
        $this->writeDoc('index.md', <<<'MD'
            # Home

            Antes <!-- segredo um --> depois. Crase ` solta <!-- segredo dois -->.

            Outra `<!-- exemplo no texto -->` fim.

            <!--
            segredo três

            ```
            segredo quatro
            -->

            ```html
            <!-- exemplo no bloco -->
            ```

            \`<!-- segredo seis -->\`

            > ```
            > código

            <!-- segredo sete -->

                ```
            <!-- segredo oito -->

            ``` a`b
            <!-- segredo nove -->

            - <!-- segredo dez
            MD);

        preg_match('~<template data-page-markdown>(.*?)</template>~s', (string) $this->get('/manual')->getContent(), $matches);

        $this->assertStringNotContainsString('segredo', $matches[1]);
        $this->assertStringContainsString('Antes  depois.', $matches[1]);
        $this->assertStringContainsString('exemplo no texto', $matches[1]);
        $this->assertStringContainsString('exemplo no bloco', $matches[1]);
    }

    public function test_the_home_layout_has_a_single_main_heading(): void {
        $this->writeDoc('index.md', "---\ntitle: Manual\nlayout: home\n---\n\n[!HERO]\n# Bem-vindo\n\nTexto\n[/HERO]\n\n## Seções");

        $html = (string) $this->get('/manual')->assertOk()->assertSee('manual-home', false)->assertSee('Bem-vindo')->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringNotContainsString('id="manual-toc"', $html);

        $this->writeDoc('index.md', "---\ntitle: Só cartões\nlayout: home\n---\n\n## Seções");
        $this->artisan('manual:clear');
        $this->get('/manual')->assertSee('<h1 class="manual-visually-hidden">Só cartões</h1>', false);
    }

    public function test_numbered_headings_become_steps(): void {
        $this->writeDoc('index.md', "# Home\n\n## 1. Instalar\n\nUm\n\n## 2. Abrir\n\nDois\n\n## E agora?\n\nFim");
        $this->writeDoc('a.md', "# A\n\n## 1. Sozinho\n\nTexto");

        $html = (string) $this->get('/manual')->getContent();

        $this->assertSame(2, substr_count($html, '<div class="manual-step">'));
        $this->assertStringContainsString('<span class="manual-step-number">1</span>Instalar', $html);
        $this->assertMatchesRegularExpression('~<p>Dois</p>\s*</div>\s*<h2[^>]*>E agora\?~', $html);
        $this->assertStringContainsString('1. Instalar</a>', $html);
        $this->assertStringNotContainsString('manual-step', (string) $this->get('/manual/a')->getContent());
    }

    public function test_code_without_a_language_is_plain_text(): void {
        $this->writeDoc('index.md', "# Home\n\n```\nManual document created: function\n```\n\n```text\nif null\n```");

        $html = (string) $this->get('/manual')->getContent();

        $this->assertSame(2, substr_count($html, '<span>Texto</span>'));
        $this->assertStringNotContainsString('hljs-', $html);
    }

    public function test_the_search_knows_where_each_part_starts(): void {
        $this->writeDoc('index.md', "# Home\n\nAção 🚀 inicial.\n\n## Primeira\n\nTexto um.\n\n## Segunda\n\nTexto dois.");

        $document = $this->getJson('/manual/_manual/search.json')->assertOk()->json('documents.0');

        $this->assertStringNotContainsString("\x1E", $document['content']);
        $this->assertSame(['Home', 'Primeira', 'Segunda'], array_column($document['sections'], 'title'));

        foreach ($document['sections'] as $section) {
            $this->assertStringStartsWith($section['title'], ltrim(mb_substr($document['content'], $section['start'])));
        }
    }

    public function test_sections_show_their_icon_and_color_in_the_menu(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('notas/index.md', "---\nicon: receipt\ncolor: teal\n---\n# Notas");
        $this->writeDoc('notas/emitir.md', '# Emitir');

        $html = (string) $this->get('/manual/notas/emitir')->getContent();
        preg_match('~<main class="manual-main ([\w-]+)~', $html, $matches);

        $this->assertNotEmpty($matches[1] ?? '');
        $this->assertGreaterThan(2, substr_count($html, $matches[1]));

        config()->set('manual.section_colors', false);
        $this->assertStringNotContainsString($matches[1], (string) $this->get('/manual/notas/emitir')->getContent());
    }

    public function test_the_menu_calls_the_first_page_home(): void {
        $this->writeDoc('index.md', '# Manual de Cobrança');

        $this->assertMatchesRegularExpression('~aria-current="page"[^>]*>[\s\S]{0,900}?Início~', (string) $this->get('/manual')->getContent());
    }

    public function test_no_inline_style_breaks_a_content_security_policy(): void {
        $this->writeDoc('index.md', "---\nlayout: home\n---\n\n[!HERO]\n# Oi\n[/HERO]\n\n[!CARDS from=sections]");
        $this->writeDoc('a/index.md', "---\ncolor: '#0f766e'\nimage: '@image/a.png'\n---\n# A\n\n| A | B |\n|:-:|--:|\n| 1 | 2 |");

        foreach (['/manual', '/manual/a', '/manual/nada'] as $url) {
            $this->assertDoesNotMatchRegularExpression('~<[^>]+\sstyle="~', (string) $this->get($url)->getContent(), $url);
        }
    }
}
