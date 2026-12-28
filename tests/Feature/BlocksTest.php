<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

final class BlocksTest extends TestCase {
    private function html(string $markdown, string $path = 'index'): string {
        $this->writeDoc($path . '.md', $markdown);
        $route = array_search($path . '.md', app(ManualRepository::class)->build()['routes'], strict: true);

        return app(ManualRepository::class)->page((string) $route)->html;
    }

    private function dom(string $html): \DOMXPath {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);

        return new \DOMXPath($dom);
    }

    public function test_callouts_can_be_written_as_blocks(): void {
        $html = $this->html("# A\n\ntext\n[!WARNING]\nCareful with *this*:\n\n- one\n[/WARNING]\nafter\n\n> [!TIP]\n> Quote");

        $this->assertMatchesRegularExpression('~<p>text</p>\s*<div class="manual-callout manual-callout-warning" role="note">\s*<p class="manual-callout-title"><svg.*?</svg>Atenção</p>\s*<p>Careful with <em>this</em>:</p>\s*<ul>\s*<li>one</li>\s*</ul>\s*</div>\s*<p>after</p>~s', $html);
        $this->assertStringContainsString('manual-callout-tip', $html);
        $this->assertStringNotContainsString('[/', $html);
        $this->assertStringNotContainsString('data-manual-', $html);
    }

    public function test_a_block_inside_another_with_the_same_name_closes_first(): void {
        $xpath = $this->dom($this->html("[!NOTE]\na\n[!NOTE]\nb\n[/NOTE]\nc\n[/NOTE]\n\nd"));

        $this->assertSame(1, $xpath->query('//div[contains(@class, "manual-callout-note")]/div[contains(@class, "manual-callout-note")]')->length);
        $this->assertSame(1, $xpath->query('//body/p[text()="d"]')->length);
    }

    public function test_markers_inside_code_are_only_text(): void {
        $html = $this->html("[!NOTE]\n```md\n[!TIP]\n[/NOTE]\n```\nend\n[/NOTE]\n\n`[!BUTTON] [a](b)` and [!BUTTON] alone");

        $this->assertSame(1, substr_count($html, 'manual-callout-title'));
        $this->assertStringContainsString('[/NOTE]', strip_tags($html));
        $this->assertStringContainsString('<code>[!BUTTON] [a](b)</code> and [!BUTTON] alone', $html);
        $this->assertStringNotContainsString('manual-button', $html);
    }

    public function test_a_header_has_text_buttons_and_a_column_beside(): void {
        $this->writeDoc('a.md', '# Página A');
        $xpath = $this->dom($html = $this->html("[!HERO align=center]\n# Olá\n\nResumo.\n\n[!BUTTON] [Abrir](a.md)\n[!BUTTON outline] [!ICON github] [Código](https://x.test)\n\n[!ASIDE]\nLado\n[/ASIDE]\n[/HERO]\n\n## Fim"));

        $this->assertSame(1, $xpath->query('//div[contains(@class, "manual-hero-center")]/div[@class="manual-hero-text"]/following-sibling::div[@class="manual-hero-aside"]/p[text()="Lado"]')->length);
        $this->assertSame(1, $xpath->query('//p[@class="manual-actions"]/a[@class="manual-button" and contains(@href, "/manual/a")]')->length);
        $this->assertSame(1, $xpath->query('//a[@class="manual-button manual-button-outline"]/*[local-name()="svg"]')->length);
        $this->assertSame(['ola', 'fim'], array_column(app(ManualRepository::class)->page('')->document->headings, 'anchor'));
        $this->assertStringNotContainsString('[!', $html);
        $this->assertStringNotContainsString('[!', app(ManualRepository::class)->page('')->document->plainText);

        $first = $this->dom($this->html("[!HERO]\n[!ASIDE]\nLado\n[/ASIDE]\n# Olá\n[/HERO]", 'b'));
        $this->assertSame(1, $first->query('//div[@class="manual-hero-aside"]/following-sibling::div[@class="manual-hero-text"]')->length);
    }

    public function test_listed_cards_take_what_is_missing_from_the_page(): void {
        $this->writeDoc('guia/index.md', "---\nicon: book\ncolor: teal\n---\n# Guia");
        $this->writeDoc('guia/a.md', "---\ndescription: Sobre A\n---\n# Página A");
        $xpath = $this->dom($html = $this->html("[!CARDS columns=2]\n- [](guia/a.md)\n- [Outro](guia/a.md#x) Meu texto\n- [!ICON github] [Fora](https://x.test) Site\n[/CARDS]"));

        $this->assertSame(['Página A', 'Outro', 'Fora'], array_map(fn($node): string => $node->textContent, iterator_to_array($xpath->query('//a/span/strong'))));
        $this->assertSame(['Sobre A', 'Meu texto', 'Site'], array_map(fn($node): string => $node->textContent, iterator_to_array($xpath->query('//a/span/span'))));
        $this->assertSame(1, $xpath->query('//ul[@data-columns="2"]')->length);
        $this->assertSame(3, substr_count($html, '<span class="manual-card-icon"><svg'));
        $this->assertSame(2, substr_count($html, '<li class="manual-color-'));
        $this->assertStringNotContainsString('icons', $html);
    }

    public function test_automatic_cards_follow_the_menu(): void {
        $this->writeDoc('1.vendas/index.md', "---\ndescription: Notas\nicon: receipt\n---\n# Vendas");
        $this->writeDoc('1.vendas/a.md', "---\nupdated: 2026-01-01\n---\n# A");
        $this->writeDoc('1.vendas/b.md', "---\nupdated: 2026-05-01\nhidden: false\n---\n# B");
        $this->writeDoc('2.estoque/c.md', "---\npublished: 2026-03-01\n---\n# C");
        $this->writeDoc('3.oculta/d.md', "---\nhidden: true\nupdated: 2026-09-01\n---\n# D");
        $titles = fn(string $markdown, string $path = 'index'): array => array_map(
            fn($node): string => $node->textContent,
            iterator_to_array($this->dom($this->html($markdown, $path))->query('//strong')),
        );

        $this->assertSame(['Vendas', 'Estoque'], $titles('[!CARDS from=sections]'));
        $this->assertSame(['Estoque', 'Vendas'], $titles('[!CARDS from=sections only="estoque, vendas"]'));
        $this->assertSame(['Estoque'], $titles('[!CARDS from=sections except=vendas]'));
        $this->assertSame(['B', 'C'], $titles('[!CARDS from=recent limit=2]'));
        $this->assertSame(['A', 'B'], $titles("# Vendas\n[!CARDS from=pages]", '1.vendas/index'));
    }

    public function test_the_text_after_a_block_of_one_line_stays_outside(): void {
        $html = $this->html("# A\n\n[!CONTINUE title=\"Volte\"]\n\n## B\n[!CARDS from=sections]\nTexto.\n\n- item");
        $xpath = $this->dom($html);

        $this->assertStringContainsString('<small>Volte</small>', $html);
        $this->assertSame(1, $xpath->query('//body/h2')->length);
        $this->assertSame(1, $xpath->query('//body/p[text()="Texto."]/following-sibling::ul')->length);
    }

    public function test_a_view_creates_a_block(): void {
        $views = $this->docsPath . '/_views';
        $this->files->ensureDirectoryExists($views . '/blocks');
        $this->files->put($views . '/blocks/contato.blade.php', '<div class="contact"><h2>{{ $options[\'title\'] }}</h2>{{ $content }}</div>');
        app('view')->prependNamespace('manual', $views);

        $this->assertStringContainsString('<div class="contact"><h2>Fale &lt;b&gt;</h2><p><strong>Oi</strong></p></div>', $this->html("[!CONTATO title=\"Fale <b>\"]\n**Oi**\n[/CONTATO]"));
    }

    public function test_the_build_points_to_the_line_of_each_mistake(): void {
        $this->writeDoc('a.md', "---\ntitle: A\n---\n# A\n\n[!HERO]\ntexto\n\n[/ASIDE]\n\n[!XYZ]\n\n[!CARDS from=nada]\n\n[!CARDS]\n- [a](a.md)\n[/CARDS]\n\n[!CONTINUE]");

        $this->artisan('manual:build')
            ->expectsOutputToContain('a.md: line 6: [!HERO] was opened and never closed.')
            ->expectsOutputToContain('a.md: line 9: [/ASIDE] closes a block that was not opened.')
            ->expectsOutputToContain('a.md: line 11: there is no block named [!XYZ].')
            ->expectsOutputToContain('a.md: line 13: "from=nada" does not exist')
            ->doesntExpectOutputToContain('line 15')
            ->doesntExpectOutputToContain('line 19')
            ->assertSuccessful();

        $this->assertStringContainsString('<p>[!XYZ]</p>', app(ManualRepository::class)->page('a')->html);
    }

    public function test_code_can_wrap_and_be_grouped_in_tabs(): void {
        $xpath = $this->dom($html = $this->html("```bash tab=\"npm install\"\na\n```\n\n```bash wrap tab=Yarn\nb\n```\n\ntexto\n\n```php wrap\nc\n```\n\n``` tab=\"Só\"\nd\n```"));

        $this->assertSame(2, $xpath->query('//div[@class="manual-tabs"]/div[@class="manual-code"]')->length);
        $this->assertSame(['npm install', 'Yarn', 'PHP', 'Só'], array_map(fn($node): string => $node->textContent, iterator_to_array($xpath->query('//div[@class="manual-code-head"]/span'))));
        $this->assertSame(2, $xpath->query('//div[@data-overflow="wrap"]')->length);
        $this->assertStringNotContainsString('language-tab', $html);
    }

    public function test_the_alignment_of_table_columns_is_kept(): void {
        $html = $this->html("| A | B | C |\n|:--|:-:|--:|\n| 1 | 2 | 3 |");

        $this->assertStringContainsString('<td align="center">2</td>', $html);
        $this->assertStringContainsString('<td align="right">3</td>', $html);
    }

    public function test_text_that_looks_like_an_internal_attribute_is_kept(): void {
        $title = ' data-manual-page="x';
        $html = $this->html("[a](index.md '" . $title . "') ``data-manual-page=\"b\"``\n\n[!TIP]\n[c](index.md '" . $title . "')\n[/TIP]\n\n[d](index.md 'e')");
        $links = $this->dom($html)->query('//a');

        $this->assertSame([$title, $title, 'e'], array_map(fn($link): string => $link->getAttribute('title'), iterator_to_array($links)));
        $this->assertSame([false, false, false], array_map(fn($link): bool => $link->hasAttribute('data-manual-page'), iterator_to_array($links)));
        $this->assertStringContainsString('data-manual-page="b"</code>', $html);
    }
}
