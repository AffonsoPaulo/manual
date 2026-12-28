<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

final class DarkImagesTest extends TestCase {
    /**
     * @return list<string>
     */
    private function sources(string $markdown): array {
        $this->writeDoc('index.md', $markdown);
        preg_match_all('~<img\b[^>]*>~', app(ManualRepository::class)->page('')->html, $images);

        return array_map(function (string $image): string {
            preg_match('~src="(?:http://localhost/manual/_images/)?([^"]*)"~', $image, $source);
            preg_match('~manual-only-(\w+)~', $image, $theme);

            return trim(($theme[1] ?? '') . ' ' . $source[1]);
        }, $images[0]);
    }

    public function test_a_file_with_dark_in_the_name_is_used_in_the_dark_theme(): void {
        foreach (['a.png', 'a.dark.png', 'b.png', 'sub/c d.png', 'sub/c d.dark.png'] as $image) {
            $this->writeImage($image);
        }

        $this->assertSame(['light a.png', 'dark a.dark.png'], $this->sources('![A](@image/a.png "Legenda")'));
        $this->assertStringContainsString('loading="lazy" class="manual-only-light" width="1" height="1"', app(ManualRepository::class)->page('')->html);
        $this->assertSame(1, substr_count(app(ManualRepository::class)->page('')->html, '<figcaption>'));
        $this->assertSame(['b.png'], $this->sources('![B](@image/b.png)'));
        $this->assertSame(['light sub/c%20d.png', 'dark sub/c%20d.dark.png'], $this->sources('![C](<_images/sub/c d.png>)'));

        config()->set('manual.assets.enabled', false);
        $this->assertSame(['a.png'], $this->sources('![A](@image/a.png)'));
    }

    public function test_the_address_can_name_the_dark_version(): void {
        foreach (['a.png', 'a.dark.png', 'outra.png', 'sub/b.png', 'sub/noite.png'] as $image) {
            $this->writeImage($image);
        }

        $this->assertSame(['light a.png', 'dark outra.png'], $this->sources('![A](@image/a.png#dark=outra.png)'));
        $this->assertSame(['light sub/b.png', 'dark sub/noite.png'], $this->sources('![A](@image/sub/b.png#dark=noite.png)'));
        $this->assertSame(['light sub/b.png', 'dark a.png'], $this->sources('![A](@image/sub/b.png#dark=@image/a.png)'));
        $this->assertSame(['light https://x.test/i/a.png?v=1', 'dark https://x.test/i/b.png'], $this->sources('![A](https://x.test/i/a.png?v=1#dark=b.png)'));
        $this->assertSame(['light https://x.test/a.png', 'dark https://y.test/b.png'], $this->sources('![A](https://x.test/a.png#dark=https://y.test/b.png)'));
        $this->assertSame(['light /logo.png', 'dark /logo-escuro.png'], $this->sources('![A](/logo.png#dark=logo-escuro.png)'));
        $this->assertSame(['a.png'], $this->sources('![A](@image/a.png#dark=javascript:alert)'));
        $this->assertSame(['a.png'], $this->sources('![A](@image/a.png#dark=nada.png)'));
    }

    public function test_an_image_with_a_link_to_itself_opens_larger(): void {
        $this->writeImage('a.png');
        $this->writeImage('a.dark.png');

        $this->assertSame(['light a.png', 'dark a.dark.png'], $this->sources('[![A](@image/a.png "Ampliar")](@image/a.png)'));
        $html = app(ManualRepository::class)->page('')->html;
        $this->assertStringContainsString('_images/a.png" data-manual-zoom', $html);
        $this->assertStringContainsString('</a><figcaption>Ampliar</figcaption></figure>', $html);

        $this->sources('[![A](@image/a.png)](https://x.test)');
        $this->assertStringNotContainsString('data-manual-zoom', app(ManualRepository::class)->page('')->html);
    }

    public function test_a_new_dark_version_appears_in_a_cached_page(): void {
        config()->set('manual.cache_ttl', null);
        $this->writeImage('a.png');
        $this->assertSame(['a.png'], $this->sources('![A](@image/a.png)'));

        $this->writeImage('a.dark.png');
        $this->assertSame(['light a.png', 'dark a.dark.png'], $this->sources('![A](@image/a.png)'));
    }

    public function test_the_dark_version_comes_from_the_folder_of_the_light_one(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeImage('a.png');
        $this->writeImage('a.dark.png');
        $this->files->ensureDirectoryExists($this->docsPath . '/pt_BR/_images');
        $this->files->copy($this->docsPath . '/_images/a.png', $this->docsPath . '/pt_BR/_images/a.png');
        $this->writeDoc('pt_BR/index.md', '![A](@image/a.png)');
        $this->writeDoc('en/index.md', '![A](@image/a.png)');

        $this->get('/manual')->assertOk()->assertDontSee('a.dark.png', false);
        $this->app->setLocale('en');
        $this->get('/manual')->assertSee('a.dark.png', false);
    }

    public function test_the_build_finds_versions_that_are_missing(): void {
        foreach (['a.png', 'sozinha.dark.png'] as $image) {
            $this->writeImage($image);
        }

        $this->writeDoc('index.md', "---\nimage: nada.svg\n---\n![A](@image/a.png#dark=b.png) ![C](https://x.test/a.png#dark=b.png)");

        $this->artisan('manual:build')
            ->expectsOutputToContain('Missing image in "index.md": #dark=b.png')
            ->expectsOutputToContain('Missing image in "index.md": nada.svg')
            ->expectsOutputToContain('"_images/sozinha.dark.png" has no light version')
            ->assertSuccessful();
    }
}
