<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\MediaLocator;
use ServeraCloud\Manual\Services\ManualPathResolver;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

final class ImageServingTest extends TestCase {
    private static string $minimalPng;

    protected function setUp(): void {
        parent::setUp();

        self::$minimalPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    }

    protected function writeImage(string $relativePath, string $contents = ''): void {
        $path = $this->docsPath . '/_media/' . ltrim($relativePath, '/');
        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $contents ?: self::$minimalPng);
    }

    public function test_it_serves_a_valid_image(): void {
        $this->writeImage('screenshot.png');

        $this->get('/manual/_media/screenshot.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_it_serves_an_image_in_a_subdirectory(): void {
        $this->writeImage('icons/arrow.png');

        $this->get('/manual/_media/icons/arrow.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_it_returns_404_for_missing_image(): void {
        $this->get('/manual/_media/missing.png')->assertNotFound();
    }

    public function test_it_returns_404_for_path_with_dotdot_segment(): void {
        $this->writeImage('photo.png');

        $this->get('/manual/_media/../_media/photo.png')->assertNotFound();
    }

    public function test_it_returns_404_for_path_with_null_byte(): void {
        $this->get('/manual/_media/photo' . "\0" . '.png')->assertNotFound();
    }

    public function test_only_images_with_an_allowed_extension_inside_the_folder_are_found(): void {
        $this->writeImage('ok.PNG');
        $this->writeImage('foto.bmp');
        $this->writeImage('texto.png', 'não é uma imagem');
        $this->files->copy($this->docsPath . '/_media/ok.PNG', $this->docsPath . '/fora.png');
        $images = app(MediaLocator::class);

        $this->assertSame('image/png', $images->find('_media/ok.PNG')['type'] ?? null);

        foreach (['_media/foto.bmp', '_media/texto.png', '_media', 'fora.png', '_media/../fora.png', '_media//ok.PNG', "_media/ok.PNG\0.png"] as $path) {
            $this->assertNull($images->find($path), $path);
        }

        $this->get('/manual/_media/foto.bmp')->assertNotFound();
        $this->get('/manual/_media/texto.png')->assertNotFound();
        $this->get('/manual/fora.png')->assertNotFound();
    }

    public function test_accents_in_image_names_match_in_either_form(): void {
        $this->writeImage("instituic\u{327}a\u{303}o.png");
        $this->writeImage('ação.png');

        $this->assertNotNull(app(MediaLocator::class)->find('_media/instituição.png'));
        $this->assertNotNull(app(MediaLocator::class)->find("_media/ac\u{327}a\u{303}o.png"));
    }

    #[DataProvider('svgs')]
    public function test_every_valid_svg_is_served(string $start): void {
        $this->writeImage('a.svg', $start . '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $this->get('/manual/_media/a.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public static function svgs(): iterable {
        yield 'plain' => [''];
        yield 'blank line' => ["\n"];
        yield 'comment' => ["<!-- Generator: Editor -->\n"];
        yield 'declaration' => ["<?xml version=\"1.0\"?>\n<!-- x -->\n"];
    }

    public function test_links_to_images_open_the_image(): void {
        $this->writeImage('a.png');
        $this->writeDoc('guia/a.md', '# A' . "\n\n" . '[![t](@media/a.png)](@media/a.png) [v](../_media/a.png?x=1) [n](@media/nada.png) [site](../../painel)');
        $url = route('manual.media', ['path' => '_media/a.png']);

        $this->get('/manual/guia/a')
            ->assertSee('<a href="' . $url . '" data-manual-zoom=""><img', false)
            ->assertSee('<a href="' . $url . '?x=1">v</a>', false)
            ->assertSee('<a href="../../painel">site</a>', false);
        $this->assertSame(['guia/a.md' => ['@media/nada.png']], $this->buildWarnings('missing image'));
    }

    #[DataProvider('folders')]
    public function test_the_images_folder_is_always_relative(string $configured, string $folder): void {
        config()->set('manual.media.path', $configured);

        $this->assertSame($folder, app(ManualPathResolver::class)->mediaFolder());
    }

    public static function folders(): iterable {
        yield 'nested' => ['assets/imgs/', 'assets/imgs'];
        yield 'empty' => ['', '_media'];
        yield 'unix' => ['/var/images', '_media'];
        yield 'windows' => ['C:\\x\\imgs', '_media'];
    }

    public function test_it_returns_404_when_images_are_disabled(): void {
        $this->app['config']->set('manual.media.enabled', false);
        $this->writeImage('photo.png');

        $this->get('/manual/_media/photo.png')->assertNotFound();
    }

    public function test_relative_image_src_is_rewritten_in_rendered_html(): void {
        $this->writeImage('screenshot.png');
        $this->writeDoc('index.md', "# Home\n\n![A screenshot](_media/screenshot.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/screenshot.png']) . '"', false);
    }

    public function test_relative_image_src_from_subdirectory_is_rewritten_correctly(): void {
        $this->writeImage('screenshot.png');
        $this->writeDoc('guide/page.md', "# Page\n\n![A screenshot](../_media/screenshot.png)");

        $this->get('/manual/guide/page')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/screenshot.png']) . '"', false);
    }

    public function test_external_image_src_is_not_rewritten(): void {
        $this->writeDoc('index.md', "# Home\n\n![Logo](https://example.com/logo.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="https://example.com/logo.png"', false);
    }

    public function test_absolute_image_src_is_not_rewritten(): void {
        $this->writeDoc('index.md', "# Home\n\n![Logo](/public/logo.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="/public/logo.png"', false);
    }

    public function test_image_src_is_not_rewritten_when_images_disabled(): void {
        $this->app['config']->set('manual.media.enabled', false);
        $this->writeDoc('index.md', "# Home\n\n![A screenshot](_media/screenshot.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="_media/screenshot.png"', false);
    }

    public function test_at_image_alias_resolves_from_root_document(): void {
        $this->writeImage('logo.png');
        $this->writeDoc('index.md', "# Home\n\n![Logo](@media/logo.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/logo.png']) . '"', false);
    }

    public function test_at_image_alias_resolves_from_subdirectory(): void {
        $this->writeImage('logo.png');
        $this->writeDoc('getting-started/deep/page.md', "# Deep\n\n![Logo](@media/logo.png)");

        $this->get('/manual/getting-started/deep/page')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/logo.png']) . '"', false);
    }

    public function test_at_image_alias_supports_subdirectory_media(): void {
        $this->writeImage('icons/arrow.png');
        $this->writeDoc('index.md', "# Home\n\n![Arrow](@media/icons/arrow.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/icons/arrow.png']) . '"', false);
    }

    public function test_at_image_alias_not_rewritten_when_images_disabled(): void {
        $this->app['config']->set('manual.media.enabled', false);
        $this->writeDoc('index.md', "# Home\n\n![Logo](@media/logo.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="@media/logo.png"', false);
    }

    public function test_at_image_alias_with_custom_images_path(): void {
        $this->app['config']->set('manual.media.path', 'assets/imgs');

        $customDir = $this->docsPath . '/assets/imgs';
        $this->files->ensureDirectoryExists($customDir);
        $this->files->put($customDir . '/logo.png', self::$minimalPng);

        $this->writeDoc('index.md', "# Home\n\n![Logo](@media/logo.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => 'assets/imgs/logo.png']) . '"', false);
    }

    public function test_at_image_alias_with_empty_remainder_is_not_rewritten(): void {
        $this->writeDoc('index.md', "# Home\n\n![Empty](@media/)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="@media/"', false);
    }

    public function test_at_images_plural_alias_resolves_from_root_document(): void {
        $this->writeImage('logo.png');
        $this->writeDoc('index.md', "# Home\n\n![Logo](@media/logo.png)");

        $this->get('/manual')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/logo.png']) . '"', false);
    }

    public function test_svg_is_served_with_attachment_content_disposition(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10" fill="red"/></svg>';
        $this->writeImage('diagram.svg', $svg);

        $this->get('/manual/_media/diagram.svg')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=diagram.svg');
    }

    public function test_at_images_plural_alias_resolves_from_subdirectory(): void {
        $this->writeImage('logo.png');
        $this->writeDoc('getting-started/deep/page.md', "# Deep\n\n![Logo](@media/logo.png)");

        $this->get('/manual/getting-started/deep/page')
            ->assertOk()
            ->assertSee('src="' . route('manual.media', ['path' => '_media/logo.png']) . '"', false);
    }
}
