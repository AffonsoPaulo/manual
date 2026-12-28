<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Illuminate\Auth\GenericUser;
use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Support\FileCard;
use ServeraCloud\Manual\Support\Video;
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

    public function test_a_video_opened_alone_can_play(): void {
        $this->writeDoc('_files/a.mp4', "\0\0\0\x18ftypmp42\0\0\0\0mp42isom");

        $policy = $this->get('/manual/_files/a.mp4')->assertOk()->headers->get('Content-Security-Policy');
        $this->assertSame("default-src 'none'; style-src 'unsafe-inline'; media-src 'self'", $policy);
    }

    public function test_what_the_browser_shows_opens_in_another_tab(): void {
        $this->writeDoc('_files/a.pdf', "%PDF-1.4\n");
        $this->writeDoc('_files/b.csv', 'a;b');
        $this->writeDoc('index.md', "[A](@file/a.pdf) [B](@file/b.csv)\n\n[!FILE url=\"@file/a.pdf\"]\n\n[!FILE url=\"@file/b.csv\"]\n\n[!CARDS]\n- [A](@file/a.pdf) x\n- [B](@file/b.csv) y\n[/CARDS]");

        $html = (string) $this->get('/manual')->assertOk()->getContent();
        $this->assertSame(3, preg_match_all('~<a [^>]*a\.pdf"[^>]*target="_blank" rel="noopener"~', $html));
        $this->assertSame(0, preg_match_all('~<a [^>]*b\.csv"[^>]*target=~', $html));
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

    public function test_a_file_block_shows_the_type_and_the_size(): void {
        $this->writeDoc('_files/tabela 1.csv', str_repeat('a;b', 1000));
        $this->writeDoc('_files/guia.pdf', "%PDF-1.4\n" . str_repeat(' ', 1_300_000));
        $this->writeDoc('index.md', '[!FILE url="@file/tabela 1.csv"]' . "\n\n" . '[!FILE url="@file/guia.pdf" title="Guia <b>"]' . "\n\n" . '[!FILE url="https://x.test/a"]' . "\n\n" . '[!FILE url="/d/c.zip"]');

        $html = $this->get('/manual')->assertOk()->getContent();
        $this->assertSame([], app(ManualRepository::class)->build()['warnings']);

        foreach (['_files/tabela%201.csv"', '<strong>tabela 1.csv</strong>', '<span>CSV · 3 KB</span>', 'Baixar</span>', '<strong>Guia &lt;b&gt;</strong>', '<span>PDF · 1,2 MB</span>', 'Abrir (abre em outra aba)</span>', '<span>x.test</span>', '<span>ZIP</span>'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        // Without a type, the address of the manual itself says nothing.
        $this->writeDoc('_files/LICENSE', 'abc');
        $this->writeDoc('_files/b.sqlite', 'abc');
        $this->writeDoc('b.md', "[!FILE url=\"@file/LICENSE\"]\n\n[!FILE url=\"@file/b.sqlite\"]");
        $this->get('/manual/b')->assertSee('<span>3 B</span>', false)->assertSee('<span>SQLITE · 3 B</span>', false);

        $this->writeDoc('_files/tabela 1.csv', 'a;b');
        $this->get('/manual')->assertSee('CSV · 3 B</span>', false);
    }

    public function test_a_file_block_never_runs_a_script(): void {
        foreach (['javascript:1/alert(1)', 'JavaScript:1/a.pdf', "java\nscript:1/a.pdf", 'data:1/a.pdf', 'https:/a', '/', ''] as $url) {
            $this->assertNull(FileCard::from($url), $url);
        }

        $this->assertNull(Video::from('javascript:1/a.mp4'));
        $this->assertSame('/a b.mp4', Video::from('/a b.mp4')?->url);

        foreach (['https://x.test/a.pdf', '//x.test/a.pdf', '/a.pdf', '@file/a b.pdf'] as $url) {
            $this->assertSame($url, FileCard::from($url)?->url);
        }
    }

    public function test_a_file_block_without_a_file_has_a_warning(): void {
        $this->writeDoc('_files/guia.pdf', 'x');
        $this->writeDoc('a.md', '[!FILE url="@file/gua.pdf"]' . "\n\n[!FILE]\n\n" . '[!FILE url="guia.pdf"]' . "\n\n" . '[!FILE url="javascript:x/a.pdf"]' . "\n\n[!ARQUIVO]");

        $this->assertSame([
            'line 3: [!FILE] needs the "url" of a file, such as "@file/guide.pdf".',
            'line 5: [!FILE] needs the "url" of a file, such as "@file/guide.pdf".',
            'line 7: [!FILE] needs the "url" of a file, such as "@file/guide.pdf".',
            'line 9: there is no block named [!ARQUIVO]. Did you mean "[!FILE]"?',
            'missing file in line 1: @file/gua.pdf. Did you mean "@file/guia.pdf"?',
        ], app(ManualRepository::class)->build()['warnings']['a.md']);
        $this->get('/manual/a')->assertOk()->assertDontSee('href="javascript', false);
    }

    public function test_a_video_can_be_one_of_the_files(): void {
        $this->writeDoc('_files/tour.mp4', 'x');
        $this->writeDoc('index.md', '![Tour](@file/tour.mp4#t=10)');
        $this->writeDoc('b.md', '![Tour](@file/apresentacao.mp4)');

        $this->get('/manual')->assertSee('src="http://localhost/manual/_files/tour.mp4#t=10"', false);
        $this->assertSame(['b.md' => ['missing file in line 1: @file/apresentacao.mp4']], app(ManualRepository::class)->build()['warnings']);
    }

    public function test_a_video_is_served_from_the_folder_of_the_images(): void {
        $video = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Console/stubs/reference/en/_media/how-to-search.mp4');
        $this->writeDoc('_media/tour.mp4', $video);
        $this->writeDoc('_media/tour.dark.mp4', $video);
        $this->writeDoc('_media/falso.mp4', '<script>alert(1)</script>');
        $this->writeDoc('index.md', "![Tour](@media/tour.mp4 \"Legenda\")\n\n[![Capa](@media/tour.mp4)](@media/tour.mp4)");

        $html = $this->get('/manual')->assertOk()->getContent();
        $this->assertSame(1, substr_count((string) $html, '<video src="http://localhost/manual/_media/tour.mp4"'));
        $this->assertStringNotContainsString('tour.dark.mp4', (string) $html);
        $this->assertStringNotContainsString('<img', (string) $html);
        $this->get('/manual/_media/tour.mp4', ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Type', 'video/mp4')->assertHeader('Content-Length', '100');
        $this->get('/manual/_media/falso.mp4')->assertNotFound();
        $this->artisan('manual:build')->doesntExpectOutputToContain('no light version')->assertSuccessful();
    }

    public function test_the_files_may_be_inside_the_folder_of_the_images(): void {
        config()->set('manual.files.path', '_media/arquivos');
        $this->writeDoc('_media/arquivos/a.csv', 'x');
        $this->writeDoc('_media/tour.vtt', "WEBVTT\n");
        $this->writeDoc('index.md', "# A\n\n[a](@file/a.csv) [l](@media/tour.vtt)");

        $this->assertSame([], app(ManualRepository::class)->build()['warnings']);
    }

    public function test_a_link_changes_when_its_file_arrives(): void {
        $this->writeDoc('index.md', "# A\n\n[g](@file/g.pdf)");
        $this->get('/manual')->assertDontSee('target="_blank" rel="noopener" title=', false);

        $this->writeDoc('_files/g.pdf', "%PDF-1.4\n");
        $this->get('/manual')->assertSee('target="_blank" rel="noopener" title=', false);
    }

    public function test_a_section_may_have_the_name_of_the_folder_of_the_images(): void {
        config()->set('manual.media.path', 'telas');
        $this->writeDoc('guia/telas/a.md', '# Uma tela');
        $this->writeDoc('telas/b.md', '# Outra');

        $this->get('/manual/guia/telas/a')->assertOk();
        $this->get('/manual/telas/b')->assertNotFound();

        $this->writeDoc('guia/telas/x.md.txt', 'a');
        $this->writeDoc('telas/z.md.txt', 'a');
        $this->artisan('manual:build')->expectsOutputToContain('"guia/telas/x.md.txt" is not a page')->doesntExpectOutputToContain('z.md.txt');
    }

    public function test_a_video_can_have_subtitles(): void {
        $video = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Console/stubs/reference/en/_media/how-to-search.mp4');
        config()->set('manual.languages', ['pt_BR', 'en', 'es']);
        config()->set('manual.media.extensions', ['mp4']);

        foreach (['tour', 'raro', 'outro', 'so-es'] as $name) {
            $this->writeDoc('_media/' . $name . '.mp4', $video);
        }

        $this->writeDoc('_media/tour.vtt', "\xEF\xBB\xBFWEBVTT\n\n00:00.000 --> 00:01.000\nOi");
        $this->writeDoc('es/_media/tour.vtt', "WEBVTT\n\n00:00.000 --> 00:01.000\nHola");
        $this->writeDoc('es/_media/so-es.vtt', "WEBVTT\n");
        $this->writeDoc('_media/raro.vtt', 'Oi');
        $this->writeDoc('_media/outro.srt', 'Oi');
        $this->writeDoc('_media/sozinho.vtt', "WEBVTT\n");
        $this->writeDoc('en/_media/tour.vtt', 'Hi');
        $this->writeDoc('es/_media/raro.srt', 'Hola');

        foreach (['pt_BR', 'en', 'es'] as $language) {
            $this->writeDoc($language . '/index.md', "# A\n\n![T](@media/tour.mp4)\n\n![R](@media/raro.mp4)\n\n![S](@media/so-es.mp4)");
        }

        $page = (string) $this->get('/manual')->getContent();
        $this->assertStringContainsString('<track kind="captions" src="http://localhost/manual/_media/tour.vtt?manual_language=pt_BR" srclang="pt-BR" label="Legendas">', $page);
        // "raro" is not valid, and "so-es" is for another language.
        $this->assertSame(1, substr_count($page, '<track'));

        $this->get('/manual/_media/tour.vtt?manual_language=pt_BR')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('text/vtt', (string) $this->get('/manual/_media/tour.vtt?manual_language=pt_BR')->headers->get('Content-Type'));
        $this->assertStringContainsString('Hola', $this->get('/manual/_media/tour.vtt?manual_language=es')->streamedContent());
        $this->get('/manual/_media/raro.vtt')->assertNotFound();
        $this->get('/manual/_media/outro.srt')->assertNotFound();

        $this->artisan('manual:build')
            ->expectsOutputToContain('"_media/raro.vtt" is not shown, because its first line is not "WEBVTT".')
            ->expectsOutputToContain('"_media/outro.srt" is not shown')
            ->expectsOutputToContain('"_media/sozinho.vtt" has no video with the same name')
            ->expectsOutputToContain('"en/_media/tour.vtt" is not shown, because its first line')
            ->expectsOutputToContain('"es/_media/raro.srt" is not shown')
            ->doesntExpectOutputToContain('"_media/tour.vtt"');
    }

    public function test_the_controls_of_the_videos_can_be_chosen(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual')->assertSee('data-video-controls="skip volume subtitles speed download pip fullscreen"', false);

        config()->set('manual.video_controls', ['fullscreen', 'speed', 'loop']);
        $this->get('/manual')->assertSee('data-video-controls="speed fullscreen"', false);

        config()->set('manual.video_controls', []);
        $this->get('/manual')->assertSee('data-video-controls=""', false);
    }

    public function test_the_old_name_of_the_folder_has_a_warning(): void {
        $this->writeDoc('_media/a.png', 'x');
        $this->writeDoc('a.md', "![A](@image/a.png)\n\n[B](@images/b%20c.png)");
        config()->set('manual.theme.logo', '@image/logo.svg');

        $this->assertSame([
            'line 1: there is no "@image/". Images and videos are in the folder "_media", and are written as "@media/a.png".',
            'line 3: there is no "@image/". Images and videos are in the folder "_media", and are written as "@media/b c.png".',
        ], app(ManualRepository::class)->build()['warnings']['a.md']);
        $this->artisan('manual:build')->expectsOutputToContain('there is no "@image/", used in "theme.logo". Write "@media/logo.svg".');
    }

    public function test_a_page_cannot_take_the_address_of_a_file(): void {
        $this->writeDoc('a.md', "---\nurl: _files/a\n---\n# A");

        $this->assertCount(1, app(ManualRepository::class)->build()['errors']);
    }
}
