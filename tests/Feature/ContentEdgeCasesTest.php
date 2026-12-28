<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Data\DocumentDescriptor;
use ServeraCloud\Manual\Services\DocumentScanner;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\ManualUrl;
use ServeraCloud\Manual\Tests\TestCase;

final class ContentEdgeCasesTest extends TestCase {
    #[DataProvider('codeExamples')]
    public function test_helpers_inside_any_code_block_are_shown_as_written(string $markdown): void {
        $this->writeDoc('a.md', "# Código\n\n" . $markdown . "\n\n[fora]({{ route('manual.document') }})\n");
        $html = (string) $this->get('/manual/a')->assertOk()->getContent();

        $this->assertStringContainsString("{{ route('nada') }}", html_entity_decode(strip_tags($html), ENT_QUOTES));
        $this->assertStringContainsString('<a href="http://localhost/manual">fora</a>', $html);
    }

    public static function codeExamples(): iterable {
        yield 'list step' => ["10. Passo\n\n    ```blade\n    <a>\n\n    {{ route('nada') }}\n    ```"];
        yield 'fence on the list marker' => ["- ```blade\n  <a>\n\n  {{ route('nada') }}\n  ```"];
        yield 'nested list' => ["- a\n  - b\n\n    ~~~\n    {{ route('nada') }}\n    ~~~"];
        yield 'quote' => ["> ```blade\n>\n> {{ route('nada') }}\n> ```"];
        yield 'indented' => ["Texto\n\n    {{ route('nada') }}"];
        yield 'unclosed fence in a quote' => ["> ```\n> {{ route('nada') }}\n\nFim"];
    }

    public function test_build_reports_links_to_sections_that_do_not_exist(): void {
        $this->writeDoc('b.md', "# B\n\n## Código\n\n##### Fundo\n\n## 日本");
        $this->writeDoc('a.md', "# A\n\n## Aqui\n\n[1](b.md#codigo) [2](b.md#fundo) [3](b.md#日本) [4](#aqui) [5](b.md?x=1#codigo) [6](b.md#) [7](b) [8](https://x.dev/#y)\n\n[a](b.md#código) [b](b#nada) [c](#nada) [d](c.md#x)");

        $this->assertSame(['a.md' => ['b#nada', 'c.md', '#nada']], app(ManualRepository::class)->build()['broken_links']);
    }

    public function test_links_to_the_title_of_the_page_have_a_target(): void {
        $this->writeDoc('a.md', "# Meu manual\n\n## Um\n\n[Voltar ao topo](#meu-manual) [b](b.md#um-titulo) [c](b.md#:~:text=foo)");
        $this->writeDoc('b.md', "---\ntitle: Outro\n---\n# Um título");

        foreach (['a' => 'meu-manual', 'b' => 'um-titulo'] as $path => $anchor) {
            $this->assertSame(1, substr_count((string) $this->get('/manual/' . $path)->getContent(), ' id="' . $anchor . '"'));
        }

        $this->assertSame([], app(ManualRepository::class)->build()['broken_links']);
    }

    public function test_numbers_in_titles_are_sorted_as_numbers(): void {
        foreach (['Passo 10', 'passo 2', 'Área', '日本', 'Zebra', 'Passo 1', '中国'] as $index => $title) {
            $this->writeDoc($index . '.md', '# ' . $title);
        }

        $this->writeDoc('z.md', "---\norder: 9\n---\n# Último com ordem");

        $this->assertSame(
            ['Último com ordem', 'Área', 'Passo 1', 'passo 2', 'Passo 10', 'Zebra', '中国', '日本'],
            array_column(app(DocumentScanner::class)->scan()->visibleDocuments, 'title'),
        );
    }

    public function test_front_matter_errors_point_to_the_line_of_the_file(): void {
        $this->writeDoc('a.md', "---\ntitle: A\norder: [1\n---\n# A");

        $this->get('/manual/a')->assertStatus(500)->assertSee('at line 3');

        $this->writeDoc('b.md', "\n\n---\ntitle: A\norder: [1\n---\n# A");
        $this->get('/manual/b')->assertStatus(500)->assertSee('at line 5');
    }

    public function test_fields_left_blank_are_the_same_as_missing_ones(): void {
        $document = $this->document("---\ntitle:\nslug:\nurl:\norder:\ndescription:\nkey:\nhidden:\n---\n# Página");

        $this->assertSame('Página', $document->title);
        $this->assertNull($document->order);
        $this->assertFalse($document->hidden);
    }

    public function test_a_stray_backtick_in_a_table_only_affects_its_row(): void {
        $this->assertStringContainsString(
            'href="http://localhost/manual"',
            $this->html("| A | B |\n|---|---|\n| ` | x |\n| [i]({{ route('manual.document') }}) | y |\n| ` | z |"),
        );
    }

    public function test_spaces_after_a_callout_marker_leave_no_blank_line(): void {
        $this->assertStringContainsString("Nota</p><p>Texto</p>", str_replace("\n", '', $this->html("> [!NOTE]  \n> Texto")));
    }

    public function test_links_find_files_whose_accents_are_written_in_the_other_form(): void {
        $this->writeDoc("instituic\u{327}a\u{303}o.md", '# Outra');

        $this->assertStringNotContainsString('data-broken-link', $this->html('[a](instituição.md)'));
    }

    public function test_headings_about_callouts_keep_their_anchor(): void {
        $this->writeDoc('a.md', "# Título\n\n## Usar `[!NOTE]` aqui\n\n## Fim");

        $this->get('/manual/a')
            ->assertSee('<h2 id="usar-note-aqui">', false)
            ->assertSee('href="#usar-note-aqui"', false);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function titles(): iterable {
        yield 'trailing hash' => ['# C#', 'C#'];
        yield 'closing sequence' => ['# Título ##', 'Título'];
        yield 'underscores' => ['# source_path', 'source_path'];
        yield 'inline code' => ['# Uso do `cache_ttl`', 'Uso do cache_ttl'];
        yield 'emphasis' => ['# Um *guia* **rápido**', 'Um guia rápido'];
        yield 'setext' => ["Guia\n====", 'Guia'];
        yield 'heading inside a longer fence' => ["````md\n```\n# falso\n```\n````\n\n# Real", 'Real'];
        yield 'numeric front matter' => ["---\ntitle: 2024\n---\n", '2024'];
        yield 'version front matter' => ["---\ntitle: 1.10 # comentário\n---\n", '1.10'];
        yield 'date front matter' => ["---\ntitle: 2024-01-01\n---\n", '2024-01-01'];
        yield 'empty front matter' => ["---\n---\n# Vazio", 'Vazio'];
        yield 'byte order mark' => ["\xEF\xBB\xBF---\ntitle: Com BOM\n---\n", 'Com BOM'];
        yield 'windows-1252' => ["# Institui\xe7\xe3o", 'Instituição'];
        yield 'utf-16' => ["\xFF\xFE#\0 \0O\0i\0", 'Oi'];
    }

    #[DataProvider('titles')]
    public function test_title_is_read_as_the_author_wrote_it(string $markdown, string $title): void {
        $document = $this->document($markdown);

        $this->assertSame($title, $document->title);
        $this->get('/manual/page')->assertOk()->assertSee('<h1>' . e($title) . '</h1>', false);
        $this->getJson('/manual/_manual/search.json')->assertOk()->assertJsonPath('documents.0.title', $title);
    }

    public function test_hidden_is_respected_in_files_with_a_byte_order_mark(): void {
        $this->assertTrue($this->document("\xEF\xBB\xBF---\nhidden: true\n---\n# Segredo")->hidden);
    }

    public function test_letters_are_not_taken_for_line_breaks(): void {
        $this->assertSame('Успех---', $this->document("---\ndescription: Успех---\n---\n# A")->description);
    }

    public function test_blank_lines_before_the_front_matter_do_not_expose_a_hidden_page(): void {
        $document = $this->document("\n \n---\nhidden: true\n---\n# Segredo");

        $this->assertTrue($document->hidden);
        $this->assertSame('Segredo', $document->title);
    }

    public function test_search_text_keeps_code_numbers_and_identifiers(): void {
        $text = $this->document("# T\n\n2024 foi bom. Use source_path.\n\n```php\nminha_funcao();\n```\n\n| A | B |\n|---|---|\n| um | dois |")->plainText;

        $this->assertSame('T 2024 foi bom. Use source_path. minha_funcao(); A B um dois', $text);
    }

    public function test_code_blocks_show_entities_and_control_characters_literally(): void {
        $this->assertStringContainsString('&amp;lt;b&amp;gt;', strip_tags($this->html("```html\n&lt;b&gt;\n```")));
        $this->assertStringContainsString('oi', $this->html("```bash\necho \x1b[31m oi\n```"));
    }

    public function test_heading_anchors_are_unique_and_do_not_shadow_the_layout(): void {
        preg_match_all('/ id="([^"]+)"/', $this->html("## Foo\n\n### Foo\n\n## Foo 2\n\n## Manual TOC\n\n## 日本\n\n## ![ícone](a.png) Com imagem\n\n##\n\n## !!!"), $matches);

        $this->assertSame(['foo', 'foo-2', 'foo-2-2', 'manual-toc-2', '日本', 'com-imagem', 'section'], $matches[1]);
        $this->assertSame(
            $matches[1],
            array_column(app(DocumentScanner::class)->scan()->documentForRoute('page')->headings, 'anchor'),
        );
    }

    public function test_links_and_images_with_accents_and_spaces_are_resolved(): void {
        $this->writeDoc('instituição.md', '# I');
        $this->writeDoc('meu guia.md', '# G');
        $this->writeImage('minha foto.png');

        $html = $this->html('[a](instituição.md#topo) [b](<meu guia.md>) ![c](<_images/minha foto.png>) ![d](<@image/minha foto.png?v=1>)');
        preg_match_all('/(?:href|src)="([^"]+)"/', $html, $matches);

        $this->assertCount(4, $matches[1]);
        $this->assertStringEndsWith('#topo', $matches[1][0]);
        $this->assertStringEndsWith('?v=1', $matches[1][3]);

        foreach ($matches[1] as $url) {
            $this->assertSame(200, $this->get($url)->baseResponse->getStatusCode(), $url);
        }
    }

    public function test_a_stray_backtick_does_not_disable_helpers_in_other_blocks(): void {
        $markdown = $this->document("Um ` solto.\n\n- item `\n- [x]({{ doc_public('page') }}) e `{{ doc_public('page') }}`\n\n``a ` {{ doc_public('page') }}``")->markdown;

        $this->assertStringContainsString('- [x](http://localhost/manual/page) e `{{ doc_public(\'page\') }}`', $markdown);
        $this->assertStringContainsString("``a ` {{ doc_public('page') }}``", $markdown);
    }

    public function test_addresses_with_special_characters_open_the_page(): void {
        $files = ['C#/tipos.md', 'C#.md', '50%25.md', 'usuarios/{id}.md', 'a & b + c.md', 'emissão, etapa=1.md'];

        foreach ($files as $file) {
            $this->writeDoc($file, '# Título de ' . md5($file));
        }

        $this->writeDoc('duvida.md', "---\nslug: 'como-funciona?'\n---\n# Título de " . md5('duvida.md'));
        $this->writeImage('print #1 {a}.png');
        $this->writeDoc('page.md', "# P\n\n[c](C%23.md) [d]({{ doc_public('usuarios/{id}') }})\n\n![i](@image/print%20%231%20{a}.png)");

        $open = fn(string $url) => $this->get((string) strtok(html_entity_decode($url), '#'))->assertOk();
        $repository = app(ManualRepository::class);
        $documents = app(DocumentScanner::class)->scan()->visibleDocuments;
        $this->assertCount(count($files) + 2, $documents);

        foreach ($repository->searchIndex()['documents'] as $entry) {
            $open($entry['url'])->assertSee($entry['title']);
        }

        preg_match_all('/(?:href|src)="(http[^"]+)"/', $repository->page('page')->html, $urls);
        $this->assertCount(3, $urls[1]);
        array_map($open, $urls[1]);

        $this->artisan('manual:build')->assertSuccessful();
    }

    public function test_only_the_path_of_an_address_is_filled_in(): void {
        $this->writeDoc('a.md', '# A');
        url()->useOrigin('http://manual-path.test');

        $this->assertSame('http://manual-path.test/manual/a', ManualUrl::document('a'));
    }

    public function test_title_heading_is_shown_once(): void {
        $this->writeDoc('igual.md', "# Título & *cia*\n\nTexto.");
        $this->writeDoc('diferente.md', "---\ntitle: Curto\n---\n# Um título longo");

        $this->assertSame(1, substr_count((string) $this->get('/manual/igual')->getContent(), '<h1'));
        $this->get('/manual/diferente')->assertSee('Um título longo');
    }

    public function test_unsafe_markup_is_neutralized(): void {
        $html = $this->html("<script>alert(1)</script>\n\n<img src=x onerror=alert(1)>\n\n[j](javascript:alert(1))\n\n```html\n<script>alert(2)</script>\n&lt;img src=x onerror=alert(3)&gt;\n```");

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    private function document(string $markdown): DocumentDescriptor {
        $this->writeDoc('page.md', $markdown);
        $document = app(DocumentScanner::class)->scan()->documentForRoute('page');
        $this->assertNotNull($document);

        return $document;
    }

    private function html(string $markdown): string {
        $this->writeDoc('page.md', $markdown);
        clearstatcache();

        return app(ManualRepository::class)->page('page')->html;
    }

    public function test_links_to_sections_may_keep_the_accents_as_on_github(): void {
        $this->writeDoc('guia.md', "# Guia\n\n## Instalação & uso\n\n[aqui](#instalação--uso)");
        $this->writeDoc('index.md', "# Início\n\n[a](guia.md#instalação--uso) [b](guia.md#instalacao-uso) [c](guia.md#não-existe)");

        $this->get('/manual')->assertSee('/manual/guia#instalacao-uso">a<', false)->assertSee('/manual/guia#instalacao-uso">b<', false);
        $this->get('/manual/guia')->assertSee('href="#instalacao-uso">aqui<', false);
        $this->assertSame(['index.md' => ['guia.md#não-existe']], app(ManualRepository::class)->build()['broken_links']);
    }
}
