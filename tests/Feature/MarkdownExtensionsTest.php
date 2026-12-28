<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Tests\TestCase;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use PHPUnit\Framework\Attributes\DataProvider;

final class MarkdownExtensionsTest extends TestCase {
    public function test_markdown_can_be_extended(): void {
        $this->writeDoc('index.md', "# Home\n\nTexto[^1].\n\n[^1]: Nota de rodapé.");
        $this->get('/manual')->assertOk()->assertDontSee('class="footnotes"', false);

        $this->useMarkdown([FootnoteExtension::class]);
        $this->get('/manual')->assertOk()->assertSee('class="footnotes"', false);
    }

    /**
     * @param  list<class-string>  $extensions
     * @param  array<string, mixed>  $options
     * @param  list<string>  $anchors
     */
    #[DataProvider('headings')]
    public function test_the_table_of_contents_always_matches_the_page(array $extensions, array $options, string $markdown, array $anchors): void {
        $this->useMarkdown($extensions, $options);
        $this->writeDoc('a.md', "# Título\n\n" . $markdown);
        $page = app(ManualRepository::class)->page('a');

        $this->assertSame($anchors, array_column($page->tableOfContents(), 'anchor'));

        foreach ($anchors as $anchor) {
            $this->assertSame(1, substr_count($page->html, ' id="' . $anchor . '"'), $anchor);
        }

        $this->assertStringNotContainsString('<h1', $page->articleHtml());
    }

    public static function headings(): iterable {
        yield 'footnotes' => [[FootnoteExtension::class], [], "## Foo[^1]\n\n## B\n\n[^1]: Nota", ['foo', 'b']];
        yield 'raw html' => [[], ['html_input' => 'allow'], "<h2>Bar</h2>\n\n## Bar\n\n## B", ['bar', 'b']];
        yield 'escaped html' => [[], ['html_input' => 'escape'], "## Um <b>x</b>\n\n## B", ['um-x', 'b']];
        yield 'ids chosen by the author' => [[AttributesExtension::class], [], "## Foo {#custom}\n\n## Custom", ['custom', 'custom-2']];
        yield 'permalinks' => [[HeadingPermalinkExtension::class], [], "## Foo\n\n## B", ['foo', 'b']];
    }

    public function test_raw_html_cannot_cut_the_page_short(): void {
        $this->useMarkdown([], ['html_input' => 'allow']);
        $this->writeDoc('a.md', "# T\n\nantes\n\n</div>\n\n**depois**\n\n</div></div>\n\nfim");

        $this->get('/manual/a')->assertOk()->assertSeeInOrder(['<p>antes</p>', '<strong>depois</strong>', '<p>fim</p>'], false);
    }

    /**
     * @param  list<class-string>  $extensions
     * @param  array<string, mixed>  $options
     */
    private function useMarkdown(array $extensions, array $options = []): void {
        config()->set('manual.markdown', ['extensions' => $extensions, 'options' => $options]);

        // The services are created again, as in a new request.
        foreach (array_keys($this->app->getBindings()) as $service) {
            if (str_starts_with($service, 'AffonsoPaulo\\')) {
                $this->app->forgetInstance($service);
            }
        }
    }
}
