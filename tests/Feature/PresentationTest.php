<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Tests\TestCase;

final class PresentationTest extends TestCase {
    public function test_bundled_assets_work_without_being_published(): void {
        $this->writeDoc('index.md', '# Home');
        $html = (string) $this->get('/manual')->assertOk()->getContent();

        $this->assertSame(5, preg_match_all('~(?:href|src)="([^"]+/_manual/assets/[^"]+)"~', $html, $matches));

        foreach ($matches[1] as $url) {
            $this->get(html_entity_decode($url))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $this->get('/manual/_manual/assets/fonts/outfit-latin-wght-normal.woff2')->assertOk()->assertHeader('Content-Type', 'font/woff2');
    }

    #[DataProvider('unknownAssets')]
    public function test_only_bundled_files_are_served_as_assets(string $path): void {
        $this->get('/manual/_manual/assets/' . $path)->assertNotFound();
    }

    public static function unknownAssets(): iterable {
        yield 'missing' => ['nada.css'];
        yield 'traversal' => ['../../composer.json'];
        yield 'encoded traversal' => ['..%2F..%2Fcomposer.json'];
        yield 'other type' => ['fonts/outfit-LICENSE.txt'];
    }

    public function test_appearance_is_configurable(): void {
        config()->set('manual.theme', [
            'mode' => 'dark',
            'toggle' => false,
            'logo' => 'img/logo.svg',
            'tokens' => ['accent' => ['#0f766e', '#2dd4bf'], 'font' => 'Inter', 'bad name' => 'x', 'bg' => 'red;}</style><script>'],
        ]);
        config()->set('manual.assets.css', ['css/manual.css']);
        config()->set('manual.assets.js', ['https://cdn.test/a.js']);
        config()->set('manual.links', ['Sistema' => '/painel']);
        config()->set('manual.edit_url', 'https://git.test/edit/{path}');
        $this->writeDoc('guia/olá mundo.md', '# Olá');

        $this->get('/manual/guia/olá mundo')
            ->assertOk()
            ->assertSee('data-theme="dark"', false)
            ->assertSee('src="http://localhost/img/logo.svg"', false)
            ->assertSee(':root{--accent:light-dark(#0f766e,#2dd4bf);--font:Inter;--bg:red/stylescript;}', false)
            ->assertSee('href="http://localhost/css/manual.css"', false)
            ->assertSee('src="https://cdn.test/a.js"', false)
            ->assertSee('href="http://localhost/painel"', false)
            ->assertSee('href="https://git.test/edit/guia/ol%C3%A1%20mundo.md"', false)
            ->assertDontSee('data-theme-toggle', false);
    }

    public function test_callouts_figures_and_code_have_their_own_markup(): void {
        $this->writeImage('a.png');
        $this->writeDoc('index.md', <<<'MD'
            # Home

            > [!WARNING]
            > Cuidado com *isto*.

            > [!NOTE]
            >
            > Separado.

            > Citação [!NOTE] comum.

            ![Tela](@image/a.png "Legenda")

            [![Tela](@image/a.png "Ampliar")](@image/a.png)

            Texto com ![ícone](@image/a.png) no meio.

            ```php
            echo 1;
            ```

            [quebrado](nada.md)
            MD);

        $this->get('/manual')
            ->assertOk()
            ->assertSee('<p class="manual-callout-title">Atenção</p>', false)
            ->assertSee('<p>Cuidado com <em>isto</em>.</p>', false)
            ->assertSee('<p class="manual-callout-title">Nota</p>', false)
            ->assertSee('<p>Citação [!NOTE] comum.</p>', false)
            // Lazy images without a size push the text down after the browser reached the #section of the address.
            ->assertDontSee('loading="lazy"', false)
            ->assertSee('<figcaption>Legenda</figcaption>', false)
            ->assertSee('</a><figcaption>Ampliar</figcaption></figure>', false)
            ->assertSee('<p>Texto com <img', false)
            ->assertSee('<div class="manual-code" data-language="php">', false)
            ->assertSee('data-broken-link', false);

        $this->assertStringNotContainsString(
            '[!WARNING]',
            $this->getJson('/manual/_manual/search.json')->json('documents.0.content'),
        );
    }

    public function test_a_section_index_without_text_lists_its_pages(): void {
        $this->writeDoc('guia/index.md', "---\ndescription: Resumo\n---\n# Guia");
        $this->writeDoc('guia/a.md', "---\ndescription: Sobre A\n---\n# Página A");
        $this->writeDoc('guia/sub/b.md', '# Página B');
        $this->writeDoc('guia/oculta.md', "---\nhidden: true\n---\n# Oculta");

        $this->get('/manual/guia')
            ->assertOk()
            ->assertSeeInOrder(['class="manual-children"', 'Página A', 'Sobre A', 'Sub'], false)
            ->assertDontSee('Oculta');

        $this->writeDoc('guia/index.md', "# Guia\n\nTexto do autor.");
        $this->get('/manual/guia')->assertOk()->assertDontSee('manual-children', false);
    }

    public function test_an_empty_manual_explains_how_to_start(): void {
        $this->get('/manual')->assertNotFound()->assertSee('php artisan manual:init');

        config()->set('app.debug', false);
        $this->get('/manual')->assertNotFound()->assertDontSee('artisan')->assertSee('ainda não tem páginas');
    }

    public function test_a_manual_without_a_home_page_opens_the_first_one(): void {
        $this->writeDoc('guia/a.md', '# A');

        $this->get('/manual')->assertRedirect('/manual/guia/a');
    }

    public function test_error_screens_keep_the_navigation(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('ruim.md', "---\norder: x\n---\n# Ruim");

        $this->get('/manual/nada')->assertNotFound()->assertSee('class="manual-nav"', false)->assertSee('data-manual-search', false);
        $this->get('/manual/ruim')->assertStatus(500)->assertSee('class="manual-nav"', false);
        $this->get('/manual')->assertOk()->assertSee('1 documento com problema')->assertSee('ruim.md');

        config()->set('app.debug', false);
        $this->get('/manual')->assertOk()->assertDontSee('ruim.md');
        $this->get('/manual/ruim')->assertStatus(500)->assertDontSee('order');
    }

    public function test_texts_written_by_authors_are_escaped_on_every_screen(): void {
        $attack = '"><script>alert(1)</script>';
        config()->set('manual.site_title', $attack);
        config()->set('manual.links', [$attack => '/x']);
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc("a/b.md", "---\ntitle: '{$attack}'\ndescription: '{$attack}'\n---\n## {$attack}\n\n### `{$attack}`\n\n> [!NOTE]\n> {$attack}\n\n![{$attack}](x.png '{$attack}')\n\n```{$attack}\n{$attack}\n```");
        $this->writeDoc('c.md', "---\norder: '{$attack}'\n---");
        $this->writeDoc('d.md', "{{ route('{$attack}') }}");

        foreach (['', '/a/b', '/c', '/d', '/nada', '/' . rawurlencode($attack)] as $path) {
            $this->assertStringNotContainsString('<script>alert', (string) $this->get('/manual' . $path)->getContent(), $path);
        }
    }

    public function test_views_published_from_the_previous_version_still_render(): void {
        $views = $this->docsPath . '/_views';
        $this->files->ensureDirectoryExists($views . '/partials');
        $this->files->put($views . '/page.blade.php', '<title>{{ $document->title }} {{ $siteTitle }}</title>{{ $searchEndpoint }}{{ $assetsEnabled }}'
            . "@include('manual::partials.navigation', ['items' => \$navigation])"
            . '@foreach ($breadcrumbs as $b)<i>{{ $b->url }}{{ $b->title }}</i>@endforeach'
            . '{!! $page->html !!}{{ $previousPage["title"] }}{{ $nextPage["url"] ?? "fim" }}');
        $this->files->put($views . '/partials/navigation.blade.php', '@foreach ($items as $item)<b>{{ $item["label"] }}{{ $item["url"] }}{{ $item["active"] }}{{ $item["expanded"] }}{{ count($item["children"]) }}</b>@endforeach');
        $this->files->put($views . '/not-found.blade.php', 'antiga {{ $siteTitle }} {{ $homeUrl }}');
        $this->files->put($views . '/error.blade.php', 'antiga {{ $siteTitle }} <code>{{ $message }}</code>');
        app('view')->prependNamespace('manual', $views);
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('a.md', '# Página');
        $this->writeDoc('quebrada.md', '{{ route("nada") }}');

        $this->get('/manual/a')->assertOk()->assertSee('Home')->assertSee('fim');
        $this->get('/manual/nada')->assertNotFound()->assertSee('antiga');
        $this->get('/manual/quebrada')->assertStatus(500)->assertSee('does not exist');
        config()->set('app.debug', false);
        $this->get('/manual/quebrada')->assertStatus(500)->assertDontSee('<code></code>', false);
    }

    public function test_a_disguised_svg_is_downloaded_instead_of_displayed(): void {
        $this->files->ensureDirectoryExists($this->docsPath . '/_images');
        $this->files->put($this->docsPath . '/_images/a.png', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->writeImage('b.png');

        $this->assertStringStartsWith(
            'attachment',
            (string) $this->get('/manual/_images/a.png')->assertOk()->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString(
            'sandbox',
            (string) $this->get('/manual/_images/b.png')->assertOk()->headers->get('Content-Security-Policy'),
        );
    }

    public function test_a_short_title_replaces_a_long_one_in_the_bars(): void {
        config()->set('manual.site_title', 'Secretaria de Educação & Cultura');
        $this->writeDoc('index.md', '# Início');
        $this->get('/manual')->assertSee('manual-brand-name">Secretaria de Educação &amp; Cultura<', false)->assertDontSee('title="Secretaria', false);

        config()->set('manual.site_short_title', 'S&C');

        foreach (['/manual' => 200, '/manual/nada' => 404] as $url => $status) {
            $html = (string) $this->get($url)->assertStatus($status)
                ->assertSee('manual-brand-name">S&amp;C<', false)
                ->assertSee('Secretaria de Educação &amp; Cultura</title>', false)
                ->getContent();
            $this->assertSame(2, substr_count($html, 'title="Secretaria de Educação &amp; Cultura" aria-label="S&amp;C · Secretaria de Educação &amp; Cultura"'));
        }
    }
}
