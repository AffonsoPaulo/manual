<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Unit;

use AffonsoPaulo\Manual\Exceptions\InvalidFrontMatterException;
use AffonsoPaulo\Manual\Services\Content\FrontMatterParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageFieldsTest extends TestCase {
    /**
     * @param  array<string, mixed>  $expected
     */
    #[DataProvider('accepted')]
    public function test_it_reads_the_fields_of_a_page(string $yaml, array $expected): void {
        $this->assertSame($expected, (new FrontMatterParser())->parse("---\n{$yaml}\n---\n# A", 'a.md')->attributes);
    }

    public static function accepted(): iterable {
        yield 'dates' => ["published: 2026-03-12\nupdated: '2026-3-2' # note", ['published' => '2026-03-12', 'updated' => '2026-03-02']];
        yield 'windows line endings' => ["published: 2026-03-12\r", ['published' => '2026-03-12']];
        yield 'icon and image' => ["icon: receipt\nimage: a/b.svg\nlayout: home", ['icon' => 'receipt', 'image' => 'a/b.svg', 'layout' => 'home']];
        yield 'no page actions' => ['page_actions: []', ['page_actions' => []]];
        yield 'page actions' => ['page_actions: [link, edit]', ['page_actions' => ['link', 'edit']]];
        yield 'color' => ['color: "#0f766e"', ['color' => '#0f766e']];
        yield 'color pair' => ['color: ["#0f766e", "#2dd4bf"]', ['color' => ['#0f766e', '#2dd4bf']]];
        yield 'unquoted color' => ["color: #0f766e\nicon: x", ['color' => ' #0f766e', 'icon' => 'x']];
        yield 'unquoted color pair' => ['color: [#0f766e, #2dd4bf]', ['color' => ' [#0f766e, #2dd4bf]']];
        yield 'blank color with a comment' => ['color: # choose later', []];
    }

    #[DataProvider('rejected')]
    public function test_it_explains_an_invalid_field(string $yaml, string $message): void {
        $this->expectException(InvalidFrontMatterException::class);
        $this->expectExceptionMessage($message);

        (new FrontMatterParser())->parse("---\n{$yaml}\n---\n# A", 'a.md');
    }

    public static function rejected(): iterable {
        yield ['published: yesterday', 'year-month-day'];
        yield ['updated: 12/03/2026', 'year-month-day'];
        yield ['updated: "2026-02-30"', 'year-month-day'];
        yield ['updated: 20260312', 'year-month-day'];
        yield ['page_actions: [print]', 'markdown, link, edit'];
        yield ['page_actions: link', 'markdown, link, edit'];
        yield ['layout: wide', 'only accepts "home"'];
        yield ['icon: [a]', 'must be a string'];
    }
}
