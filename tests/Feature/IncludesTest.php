<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Tests\ReadsPages;
use AffonsoPaulo\Manual\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Text of "_includes" inside the pages.
 */
final class IncludesTest extends TestCase {
    use ReadsPages;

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

    public function test_the_size_of_a_page_counts_what_is_added_to_the_included_text(): void {
        $this->writeDoc('_includes/a.md', str_repeat("a\n", 40_000));
        $this->writeDoc('a.md', str_repeat('>', 90) . ' [!INCLUDE file=a.md]');
        $this->writeDoc('b.md', str_repeat("a\n", 60_000));

        $this->writeDoc('c.md', str_repeat("a\r", 60_000));

        $this->assertCount(3, app(ManualRepository::class)->build()['errors']);
        $this->assertLessThan(120 * 1024 * 1024, memory_get_peak_usage());
    }
}
