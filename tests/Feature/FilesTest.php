<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Illuminate\Auth\GenericUser;
use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

/**
 * Files that readers download, from the "_files" folder.
 */
final class FilesTest extends TestCase {
    public function test_files_turned_off_are_explained(): void {
        config()->set('manual.files.enabled', false);
        $this->writeDoc('_files/a.txt', 'x');
        $this->writeDoc('index.md', '[a](@file/a.txt)');

        $this->assertSame(
            ['"files.enabled" is off in config/manual.php, so this does not open: @file/a.txt'],
            app(ManualRepository::class)->build()['warnings']['index.md'],
        );
    }

    public function test_a_link_to_a_file_downloads_it(): void {
        $this->writeDoc('_files/modelos/Importação 1.csv', "nome;valor\n");
        $this->writeDoc('guia/a.md', '[Modelo](<@file/modelos/Importação 1.csv>) [Outro](../_files/modelos/Importa%C3%A7%C3%A3o%201.csv)');

        $html = (string) $this->get('/manual/guia/a')->assertOk()->getContent();
        $address = '/manual/_files/modelos/Importa%C3%A7%C3%A3o%201.csv';
        $this->assertSame(2, substr_count($html, 'href="http://localhost' . $address . '"'));

        $response = $this->get($address)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->get($address, ['If-None-Match' => (string) $response->headers->get('ETag')])->assertStatus(304);
        $this->assertSame([], app(ManualRepository::class)->build()['warnings']);
    }

    public function test_only_what_cannot_run_scripts_opens_in_the_browser(): void {
        $this->writeDoc('_files/a.pdf', "%PDF-1.4\n%x");
        $this->writeDoc('_files/a.html', '<!DOCTYPE html><html><script>alert(1)</script></html>');
        $this->writeDoc('_files/a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->writeDoc('_files/falso.pdf', '<!DOCTYPE html><html><script>alert(1)</script></html>');

        $this->assertStringStartsWith('inline', (string) $this->get('/manual/_files/a.pdf')->assertOk()->headers->get('Content-Disposition', 'inline'));

        foreach (['a.html', 'a.svg', 'falso.pdf'] as $name) {
            $this->assertStringStartsWith('attachment', (string) $this->get('/manual/_files/' . $name)->assertOk()->headers->get('Content-Disposition'));
        }
    }

    #[DataProvider('unservedPaths')]
    public function test_nothing_else_is_served(string $path): void {
        $this->writeDoc('_files/.env', 'SEGREDO=1');
        $this->writeDoc('_files/.git/config', 'x');
        $this->writeDoc('_files/leia.md', '# Leia');
        $this->writeDoc('notas.txt', 'x');
        $this->writeDoc('index.md', '# I');

        $this->get('/manual/' . $path)->assertNotFound();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unservedPaths(): array {
        return [
            'hidden' => ['_files/.env'], 'hidden folder' => ['_files/.git/config'], 'folder' => ['_files'], 'missing' => ['_files/nada.pdf'],
            'parent' => ['_files/../notas.txt'], 'encoded parent' => ['_files/%2e%2e/notas.txt'], 'backslash' => ['_files/..%5Cnotas.txt'],
            'null' => ['_files/a%00.txt'], 'outside' => ['notas.txt'], 'page' => ['_files/leia'],
        ];
    }

    public function test_a_link_out_of_the_folder_is_not_followed(): void {
        $this->writeDoc('_files/a.txt', 'x');
        $this->writeDoc('segredo.txt', 'segredo');

        if (! @symlink($this->docsPath . '/segredo.txt', $this->docsPath . '/_files/link.txt')) {
            $this->markTestSkipped('Symbolic links are not available.');
        }

        $this->get('/manual/_files/link.txt')->assertNotFound();
    }

    public function test_files_follow_the_rule_of_the_whole_manual(): void {
        $this->writeDoc('index.md', "---\nmiddleware: auth\n---\n# I");
        $this->writeDoc('_files/a.txt', 'x');

        $this->getJson('/manual/_files/a.txt')->assertUnauthorized();
        $this->actingAs(new GenericUser(['id' => 1]))->get('/manual/_files/a.txt')->assertOk();
    }

    public function test_missing_files_are_shown_with_a_suggestion(): void {
        $this->writeDoc('_files/modelo.xlsx', 'x');
        $this->writeDoc('a.md', '[a](@file/modelos.xlsx) [b](@file/Modelo.xlsx) [c](@files/nada-parecido.pdf)');

        $this->assertSame([
            'missing file in line 1: @file/modelos.xlsx. Did you mean "@file/modelo.xlsx"?',
            'missing file in line 1: @file/Modelo.xlsx. Did you mean "@file/modelo.xlsx"?',
            'missing file in line 1: @files/nada-parecido.pdf',
        ], app(ManualRepository::class)->build()['warnings']['a.md']);
    }

    public function test_a_language_can_have_its_own_file(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('_files/a.txt', 'todos');
        $this->writeDoc('en/_files/a.txt', 'english');
        $this->writeDoc('pt_BR/index.md', '[a](@file/a.txt)');
        $this->writeDoc('en/index.md', '[a](@file/a.txt)');

        $this->assertSame('todos', $this->get('/manual/_files/a.txt?manual_language=pt_BR')->streamedContent());
        $this->assertSame('english', $this->get('/manual/_files/a.txt?manual_language=en')->streamedContent());
        $this->get('/manual')->assertSee('_files/a.txt?manual_language=pt_BR', false);

        $this->writeDoc('pt_BR/index.md', '[a](@file/a.txt?v=2#x)');
        $this->get('/manual')->assertSee('_files/a.txt?manual_language=pt_BR&amp;v=2#x', false);
    }

    public function test_a_video_can_be_one_of_the_files(): void {
        $this->writeDoc('_files/tour.mp4', 'x');
        $this->writeDoc('index.md', '[!VIDEO url="@file/tour.mp4#t=10" title="Tour"]');
        $this->writeDoc('b.md', '[!VIDEO url="@file/apresentacao.mp4" title="Tour"]');

        $this->get('/manual')->assertSee('src="http://localhost/manual/_files/tour.mp4#t=10"', false);
        $this->assertSame(['b.md' => ['missing file in line 1: @file/apresentacao.mp4']], app(ManualRepository::class)->build()['warnings']);
    }

    public function test_a_page_cannot_take_the_address_of_a_file(): void {
        $this->writeDoc('a.md', "---\nurl: _files/a\n---\n# A");

        $this->assertCount(1, app(ManualRepository::class)->build()['errors']);
    }
}
