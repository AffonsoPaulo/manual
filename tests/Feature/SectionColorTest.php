<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Support\SectionColor;
use ServeraCloud\Manual\Tests\TestCase;

final class SectionColorTest extends TestCase {
    /**
     * @param  array{string, string}|null  $expected
     */
    #[DataProvider('colors')]
    public function test_it_accepts_names_and_css_colors(mixed $color, ?array $expected): void {
        config()->set('manual.theme.colors', ['finance' => ['#0f766e', '#2dd4bf'], 'green' => 'nope', 'slate' => '#000']);

        $this->assertSame($expected, SectionColor::resolve($color));
    }

    public static function colors(): iterable {
        yield ['pink', ['#b02a77', '#f59ac8']];
        yield ['finance', ['#0f766e', '#2dd4bf']];
        yield 'an invalid value keeps the built-in color' => ['green', ['#1b7040', '#7dd69b']];
        yield 'a built-in color can be changed' => ['slate', ['#000000', '#898989']];
        yield ['#0f766e', ['#0f766e', '#3e978e']];
        yield ['#abc', ['#5f6f7e', '#aabbcc']];
        yield ['#fff', ['#6c6c6c', '#ffffff']];
        yield ['rgb(300, 20, 5)', ['#d60000', '#ff3a28']];
        yield ['rgb(10%, 50%, 90%)', ['#006ace', '#288af0']];
        yield ['hsl(-40deg, 100%, 50%)', ['#cb007f', '#ff0fad']];
        yield ['hsl(0.5turn 80% 40%)', ['#007a7b', '#14b8b8']];
        yield ['oklch(60% 50% 30deg)', ['#cc2a1b', '#f0503d']];
        yield 'a pair is not adjusted' => [['#ffffff', 'rgb(0 0 0)'], ['#ffffff', 'rgb(0 0 0)']];

        foreach (['rgb(1 2)', 'rgb(1, 2 3)', 'rgb(1, 2%, 3)', 'hsl(200, 80, 40)', '#12', 'red', ' #fff', "#fff\n", 'var(--x)', '#fff;}', ['#fff'], ['#fff', 'red;}'], 5, null] as $invalid) {
            yield [$invalid, null];
        }
    }

    public function test_every_adjusted_color_can_be_read(): void {
        for ($red = 0; $red < 256; $red += 51) {
            for ($green = 0; $green < 256; $green += 51) {
                for ($blue = 0; $blue < 256; $blue += 51) {
                    foreach (SectionColor::resolve("rgb({$red} {$green} {$blue})") ?? [] as $theme => $color) {
                        $this->assertGreaterThanOrEqual(4.5, SectionColor::lowestContrast(SectionColor::rgb($color) ?? [0, 0, 0], $theme), $color);
                    }
                }
            }
        }
    }

    public function test_the_build_explains_fields_without_effect(): void {
        $this->writeDoc('index.md', "---\ncolor: teal\n---\n# Home");
        $this->writeDoc('a/index.md', "---\ncolor: #0f766e\nicon: receipt\n---\n# A");
        $this->writeDoc('b/index.md', "---\ncolor: vermelho\nicon: receit\n---\n# B");
        $this->writeDoc('c/index.md', "---\ncolor: '#0f766e'\n---\n# C");
        $this->writeDoc('c/d.md', "---\nlayout: home\n---\n# D");

        $this->artisan('manual:build')
            ->expectsOutputToContain('index.md: "color" only works in the index.md of a folder.')
            ->expectsOutputToContain('a/index.md: put quotes around each color in "color: #0f766e"')
            ->expectsOutputToContain('b/index.md: there is no icon named "receit"')
            ->expectsOutputToContain('b/index.md: the color "vermelho" is not valid')
            ->expectsOutputToContain('c/d.md: "layout: home" only works')
            ->doesntExpectOutputToContain('c/index.md')
            ->assertSuccessful();
    }
}
