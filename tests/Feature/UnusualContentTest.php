<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class UnusualContentTest extends TestCase {
    #[DataProvider('indentedBlocks')]
    public function test_a_block_inside_a_list_or_quote_reads_its_text(string $markdown): void {
        $html = $this->page($markdown);

        $this->assertStringContainsString('<strong>x</strong>', $html);
        $this->assertStringNotContainsString('<pre', $html);
        $this->assertStringNotContainsString('/NOTE', $html);
        $this->assertSame([], preg_grep('/HTML is removed/', array_merge(...array_values(app(ManualRepository::class)->build()['warnings'])), PREG_GREP_INVERT));
    }

    public static function indentedBlocks(): iterable {
        yield 'two digits' => ["10. Passo\n\n    [!NOTE]\n    Cuidado **x**\n    [/NOTE]"];
        yield 'nested list' => ["- a\n  - b\n\n    [!NOTE]\n    Cuidado **x**\n    [/NOTE]"];
        yield 'tab' => ["- a\n\n\t[!NOTE]\n\tCuidado **x**\n\t[/NOTE]"];
        yield 'after a line block' => ["10. Passo\n\n    [!CONTINUE]\n\n    Depois **x**"];
        yield 'comment before the end' => ["[!NOTE]\nCuidado **x**\n<!-- nota -->\n[/NOTE]"];
        yield 'tag before the end' => ["[!NOTE]\nCuidado **x**\n\n<br>\n[/NOTE]"];
    }

    public function test_the_end_of_a_block_inside_code_or_an_open_comment_is_text(): void {
        $html = $this->page("[!NOTE]\n```\n[/NOTE]\n```\n\n<!--\n[/NOTE]\n-->\n\nAinda dentro\n[/NOTE]\n\nFora");

        $this->assertMatchesRegularExpression('~manual-callout.*Ainda dentro.*</div>.*Fora~s', $html);
        $this->assertSame(1, substr_count($html, '[/NOTE]'));
    }

    public function test_code_that_opens_a_comment_does_not_shorten_the_copied_source(): void {
        $source = $this->copied("# T\n\nUse `<!--` para abrir.\n\nResto com [link](b.md).");
        $this->assertStringContainsString('Use `<!--` para abrir.', $source);
        $this->assertStringContainsString('Resto com [link](b.md).', $source);

        $source = $this->copied("# T\n\nUse `<!--` aqui. \\`<!-- segredo ` -->\n\nx ` y\n`<!-- segredo ` -->\n\n<!--\nsegredo\n-->\nFim");
        $this->assertStringNotContainsString('segredo', $source);
        $this->assertStringContainsString('Fim', $source);
    }

    public function test_the_copied_source_has_the_title_once(): void {
        foreach (["[!HERO]\n# Guia\n\nTexto.\n[/HERO]", "Guia\n====\n\nTexto."] as $markdown) {
            $this->assertSame(1, substr_count($this->copied($markdown), 'Guia'));
        }
    }

    public function test_a_dark_image_keeps_the_size_chosen_by_the_author(): void {
        config()->set('manual.markdown.options', ['html_input' => 'allow']);
        $this->writeImage('s.png');
        $this->writeImage('s.dark.png');

        $html = $this->page('<img src="@media/s.png" width="300">');
        $this->assertSame(2, substr_count($html, 'width="300"'));
        $this->assertStringNotContainsString('height="1"', $html);
    }

    public function test_settings_with_old_line_endings_keep_their_values(): void {
        $this->writeDoc('a.md', "---\rtitle: 2024\rupdated: 2026-12-03\rorder: 1\r---\r# X");
        $this->writeDoc('b.md', "---\n\"title\": 1.10\n---\n# X");

        $this->get('/manual/a')->assertOk()->assertSee('<h1>2024</h1>', false);
        $this->get('/manual/b')->assertOk()->assertSee('<h1>1.10</h1>', false);
    }

    public function test_the_options_of_a_code_without_language_can_come_in_any_order(): void {
        foreach (['wrap tab="A"', 'tab="A" wrap'] as $options) {
            $html = $this->page("``` {$options}\nx\n```\n\n``` tab=\"B\"\ny\n```");
            $this->assertStringContainsString('data-overflow="wrap"', $html);
            $this->assertStringNotContainsString('data-language="wrap"', $html);
        }
    }

    public function test_very_long_code_is_shown_without_colors(): void {
        $html = $this->page("```php\n\$a = 'a';\n```\n\n```php\n" . str_repeat("\$a = 'b';\n", 25_000) . '```');

        $this->assertSame(1, substr_count($html, 'hljs-string'));
    }

    public function test_many_blocks_of_one_line_do_not_end_the_markdown(): void {
        $html = $this->page(str_repeat("[!CONTINUE]\n\n", 150) . "## Título\n\n- a\n  - b");

        $this->assertStringContainsString('>Título</h2>', $html);
        $this->assertSame(2, substr_count($html, '<ul>'));
    }

    public function test_what_is_in_a_comment_is_not_resolved(): void {
        $this->assertStringContainsString('Texto', $this->page("<!-- {{ route('nao-existe') }} -->\n\n<!--\n{{ doc('nada') }}\n-->\n\nTexto"));
    }

    public function test_a_list_inside_the_item_of_a_card_has_its_own_cards(): void {
        $html = $this->page("[!CARDS]\n- [Um](https://a.b) Texto um.\n  - [Dois](https://c.d) Texto dois.\n- [Três](https://e.f)\n[/CARDS]");

        $this->assertMatchesRegularExpression('~<strong>Um</strong>\s*<span>Texto um\.</span>.*<strong>Dois</strong>\s*<span>Texto dois\.</span>.*<strong>Três</strong>~s', $html);
        $this->assertSame(1, substr_count($html, 'Texto dois'));
    }

    public function test_a_line_break_separates_words(): void {
        $this->writeDoc('p.md', "# Um<br>dois\n\ntres<br>quatro");

        $this->get('/manual/_manual/search.json')->assertSee('Um dois')->assertSee('tres quatro');
    }

    public function test_marks_before_the_settings_and_damaged_bytes(): void {
        $this->writeDoc('a.md', "\u{FEFF}\u{FEFF}\u{00A0}---\nhidden: true\n---\n# A");
        $this->writeDoc('b.md', "# Ação \xE7 é");

        $this->get('/manual/_manual/search.json')->assertJsonCount(1, 'documents');
        $this->get('/manual/b')->assertOk()->assertSee('Ação');
    }

    public function test_tabs_with_the_same_name_are_reported(): void {
        $this->page("``` tab=\"A\"\nx\n```\n``` tab=\"A\"\ny\n```\n\n---\n\n``` tab=\"A\"\nx\n```");

        $this->assertCount(1, app(ManualRepository::class)->build()['warnings']['p.md']);
    }

    public function test_code_that_would_never_finish_stays_without_colors(): void {
        $html = $this->page("```css\na[href {color: red}\n[\n```\n\n```scss\ninput[type=\"text\"\n```\n\n```css\na[href] { color: red }\n```\n\n```html\n<style>\na[href {}\n</style>\n```\n\n```js\ncss`a[href {`\n```\n\n```postgres\n" . str_repeat('$a', 3000) . "\n```");

        $this->assertStringContainsString('a[href {color: red}', html_entity_decode(strip_tags($html)));
        $this->assertStringContainsString('hljs-selector-attr', $html);
    }

    public function test_thousands_of_markers_and_comments_are_read_at_once(): void {
        $this->writeDoc('p.md', "# P\n\n" . str_repeat('[!ICON x]', 30_000) . "[a](https://b.c)\n\n" . str_repeat('a`<!--b-->` ', 20_000));
        $start = microtime(true);
        $this->get('/manual/p')->assertOk();
        $this->get('/manual/p')->assertOk()->assertSee('data-page-markdown', false);

        // About 4 seconds, 8 on the slow computers of GitHub, and more than 19 when the time grows with the square.
        $this->assertLessThan(16, microtime(true) - $start);
    }

    private function page(string $markdown): string {
        $this->writeDoc('p.md', $markdown);
        preg_match('~class="[^"]*manual-article.*?(?=<footer|\z)~s', (string) $this->get('/manual/p')->assertOk()->getContent(), $matches);

        return $matches[0];
    }

    private function copied(string $markdown): string {
        $this->writeDoc('p.md', $markdown);
        preg_match('~<template data-page-markdown>(.*?)</template>~s', (string) $this->get('/manual/p')->assertOk()->getContent(), $matches);

        return html_entity_decode($matches[1]);
    }
}
