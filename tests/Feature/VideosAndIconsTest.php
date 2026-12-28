<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Checks\ConfigChecker;
use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Support\Video;
use AffonsoPaulo\Manual\Tests\ReadsPages;
use AffonsoPaulo\Manual\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Videos of the manual and of other sites, and the icon of the browser.
 */
final class VideosAndIconsTest extends TestCase {
    use ReadsPages;

    public function test_the_manual_can_have_its_own_favicon(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual')->assertDontSee('rel="icon"', false);

        config()->set('manual.theme.favicon', '@media/icone.svg');
        $this->get('/manual')->assertSee('<link rel="icon" href="http://localhost/manual/_media/icone.svg">', false);
        $this->get('/manual/nada')->assertNotFound()->assertSee('rel="icon"', false);

        config()->set('manual.theme.favicon', 'img/x.png');
        $this->get('/manual')->assertSee('<link rel="icon" href="http://localhost/img/x.png">', false);
    }

    public function test_the_favicon_can_have_an_image_for_each_place(): void {
        $this->writeDoc('index.md', '# A');
        $this->get('/manual/_manual/manifest.webmanifest')->assertNotFound();
        config()->set('manual.theme.favicon', ['ico' => 'f.ico', 'svg' => 'https://x.test/f.svg', 'apple-touch' => 'a.png']);

        $this->get('/manual')
            ->assertSee('<link rel="icon" sizes="32x32" href="http://localhost/f.ico">', false)
            ->assertSee('<link rel="icon" type="image/svg+xml" href="https://x.test/f.svg">', false)
            ->assertSee('<link rel="apple-touch-icon" href="http://localhost/a.png">', false)
            ->assertDontSee('rel="manifest"', false);

        config()->set('manual.site_title', 'Ajuda');
        config()->set('manual.theme.favicon', ['icon-192' => '@media/i.png', 'icon-mask' => 'm.png', 'aple' => 'x']);
        $this->get('/manual')->assertSee('<link rel="manifest" href="http://localhost/manual/_manual/manifest.webmanifest" crossorigin="use-credentials">', false);
        $this->get('/manual/_manual/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->assertExactJson([
            'name' => 'Ajuda', 'short_name' => 'Ajuda', 'start_url' => 'http://localhost/manual', 'scope' => 'http://localhost/manual', 'display' => 'standalone',
            'icons' => [
                ['src' => 'http://localhost/manual/_media/i.png', 'sizes' => '192x192', 'purpose' => 'any'],
                ['src' => 'http://localhost/m.png', 'sizes' => '512x512', 'purpose' => 'maskable'],
            ],
        ]);

        $warnings = app(ConfigChecker::class)->warnings();
        $this->assertContains('"aple" does not exist in "theme.favicon". Use ico, png, svg, apple-touch, icon-192, icon-512, icon-mask.', $warnings);
        $this->assertContains('missing image in "theme.favicon.icon-192": @media/i.png', $warnings);
    }

    #[DataProvider('videos')]
    public function test_videos(string $url, ?string $expected): void {
        $this->assertSame($expected, Video::from($url)?->url);
    }

    /**
     * @return iterable<array{string, string|null}>
     */
    public static function videos(): iterable {
        yield ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=x&t=1m5s', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=65'];
        yield ['https://youtu.be/dQw4w9WgXcQ?t=42', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=42'];
        yield ['http://m.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'];
        yield ['https://vimeo.com/76979871/abc123', 'https://player.vimeo.com/video/76979871?h=abc123'];
        yield ['https://player.vimeo.com/video/76979871', 'https://player.vimeo.com/video/76979871'];
        yield ['/videos/tour.mp4', '/videos/tour.mp4'];
        yield ['https://cdn.example.com/a.webm?x=1', 'https://cdn.example.com/a.webm?x=1'];
        yield ['tour.mp4', null];
        yield ['https://www.youtube.com/watch?v[]=a', null];
        yield ['https://youtu.be/"><script>', null];
        yield ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null];
        yield ['javascript:alert(1)//a.mp4', null];
        yield ['data:video/mp4;base64,AA/a.mp4', null];
        yield ['https://example.com/page', null];
        yield ['http:///', null];
        yield ['', null];
    }

    public function test_a_video_is_written_like_an_image(): void {
        $html = $this->html("![Um passeio](https://youtu.be/dQw4w9WgXcQ?t=5 \"Legenda\")\n\n![b](/a.mp4)\n\n- ![c](/c.webm)\n\n| V |\n|---|\n| ![d](/d.mp4) |\n\nVeja ![e](/e.mp4) aqui\n\n![f](/f.png)");

        $this->assertMatchesRegularExpression('~<figure><div class="manual-video">\s*<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ\?start=5" title="Um passeio".*?</div>\s*<figcaption>Legenda</figcaption></figure>~s', $html);

        foreach (['<video src="/a.mp4" title="b" controls', '<video src="/c.webm" title="c"', '<video src="/d.mp4" title="d"', 'Veja <a href="/e.mp4">e</a> aqui', '<img src="/f.png" alt="f"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertSame(['line 11: the video "e" appears as a link, because it is not alone. Leave a blank line before and after it.'], $this->warnings('index.md'));
    }

    public function test_a_mistake_in_a_video_has_a_warning(): void {
        $this->writeDoc('_media/a.mp4', 'x');
        $this->writeDoc('a.md', "![](@media/a.mp4)\n\n![Canal](https://www.youtube.com/@canal)\n\n![V](@media/b.mp4)\n\n[!VIDEO url=\"@media/a.mp4\" title=\"Tour\"]\n\n[!VIDEO](https://youtu.be/dQw4w9WgXcQ)\n\n[!VÍDEO]\n\n![x](javascript:1/a.mp4)");

        $this->assertSame([
            'line 1: the video has no description, for those who cannot see it. Write ![What it shows](@media/a.mp4).',
            'line 3: "https://www.youtube.com/@canal" is not the address of a video. Copy the one of the page that plays it.',
            'line 7: there is no block named [!VIDEO]. A video is written like an image: ![Tour](@media/a.mp4).',
            'line 9: there is no block named [!VIDEO]. A video is written like an image: ![What it shows](https://youtu.be/dQw4w9WgXcQ).',
            'line 11: there is no block named [!VIDEO]. A video is written like an image: ![What it shows](@media/tour.mp4).',
            'missing video in line 1: @media/a.mp4. The file exists, but what is inside it does not match its extension, or the extension is not in "media.extensions".',
            'missing video in line 5: @media/b.mp4. Did you mean "@media/a.mp4"?',
        ], $this->warnings('a.md'));
        $this->assertStringNotContainsString('javascript', app(ManualRepository::class)->page('a')->html);
    }

    public function test_a_video_among_other_things(): void {
        $this->writeDoc('b.md', '# B');
        $html = $this->html("| ![a](/a.mp4) | x |\n|---|---|\n\n- ![b](/b.mp4)\n  - sub\n\n[![c](/c.mp4)](/c.mp4)\n\n![d](https://cdn.test/d.png?src=a.mp4)\n\n[!CARDS]\n- ![e](/e.mp4) [Outra](b.md) Texto\n[/CARDS]");

        foreach (['<video src="/a.mp4"', '<video src="/b.mp4"', '<a href="/c.mp4">c</a>', '<img src="https://cdn.test/d.png?src=a.mp4"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringNotContainsString('e.mp4', $html);
        $this->assertMatchesRegularExpression('~href="http://localhost/manual/b".*?Outra.*?Texto~s', $html);
        $this->assertSame([
            'line 7: the video "c" appears as a link. Remove the link around it to show the player.',
            'line 12: the video "e" does not appear, because a card has a link and shows only images. Put it outside [!CARDS].',
        ], $this->warnings('index.md'));
    }

    public function test_a_replaced_image_has_its_new_size(): void {
        foreach ([10, 400] as $width) {
            foreach (['claro', 'escuro'] as $name) {
                $this->writeDoc("_media/$name.gif", 'GIF89a' . pack('v2', $width, 10) . str_repeat("\0", $width));
            }

            clearstatcache();
            $sizes[] = $this->html('![A](@media/claro.gif#dark=escuro.gif)');
        }

        $this->assertStringContainsString('width="400"', $sizes[1]);
    }
}
