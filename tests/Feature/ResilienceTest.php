<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Normalizer;
use RuntimeException;
use ServeraCloud\Manual\Exceptions\DuplicateRouteException;
use ServeraCloud\Manual\Services\ManualCache;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Services\MarkdownHelperResolver;
use ServeraCloud\Manual\Support\ManualText;
use ServeraCloud\Manual\Tests\TestCase;

final class ResilienceTest extends TestCase {
    public function test_two_saves_of_the_same_size_in_one_second_are_both_visible(): void {
        foreach (['Texto um', 'Texto do'] as $text) {
            $this->writeDoc('index.md', "# Home\n\n" . $text);
            touch($this->docsPath . '/index.md', time());
            clearstatcache();
            $this->get('/manual')->assertOk()->assertSee($text);
        }
    }

    public function test_saving_a_page_only_parses_that_page(): void {
        foreach (['a', 'b', 'c'] as $name) {
            $this->writeDoc($name . '.md', '# ' . $name);
        }

        $this->get('/manual/a')->assertOk();
        $parsed = fn(): array => array_filter(app(ManualCache::class)->trackedKeys(), fn(string $key): bool => str_starts_with($key, 'manual:metadata:'));
        $this->assertCount(3, $parsed());

        $this->writeDoc('b.md', "# Novo título\n\n## Seção\n\n## Outra");
        $this->get('/manual/b')->assertOk()->assertSee('<h1>Novo título</h1>', false)->assertSee('href="#secao"', false);
        $this->assertCount(4, $parsed());
    }

    public function test_an_invalid_document_only_affects_itself(): void {
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('yaml.md', "---\ntitle: [foo\n---\n");
        $this->writeDoc('helper.md', "{{ route('nada') }}");
        $this->writeDoc('a.md', '# Primeiro');
        $this->writeDoc('b.md', "---\nurl: a\n---\n# Duplicado");

        $this->get('/manual')->assertOk()->assertDontSee('Helper');
        $this->getJson('/manual/_manual/search.json')->assertOk()->assertJsonCount(2, 'documents');
        $this->get('/manual/a')->assertOk()->assertSee('Primeiro');
        $this->get('/manual/yaml')->assertStatus(500)->assertSee('yaml.md');
        $this->get('/manual/helper')->assertStatus(500)->assertSee('helper.md');
        $this->get('/manual/b')->assertStatus(500)->assertSee('Duplicate manual route');
        $this->artisan('manual:build')->expectsOutputToContain('Duplicate manual route')->assertFailed();
    }

    public function test_build_warms_the_same_pages_served_to_any_host(): void {
        $this->writeImage('a.png');
        $this->writeDoc('index.md', "# Home\n\n![a](@image/a.png) ![b](_images/a.png) [home](index.md) {{ route('manual.search') }}");
        $this->artisan('manual:build')->assertSuccessful();

        $keys = app(ManualCache::class)->trackedKeys();

        foreach (['http://localhost', 'http://docs.test:8080', 'http://outro.test'] as $origin) {
            $this->get($origin . '/manual')
                ->assertOk()
                ->assertSee('src="' . $origin . '/manual/_images/a.png"', false)
                ->assertSee('href="' . $origin . '/manual"', false)
                ->assertSee($origin . '/manual/_manual/search.json')
                ->assertDontSee('manual-origin');
            $this->get($origin . '/manual/_manual/search.json')->assertDontSee('manual-origin');
        }

        $this->assertSame($keys, app(ManualCache::class)->trackedKeys());
    }

    public function test_cache_works_when_the_store_refuses_to_unserialize_classes(): void {
        config()->set('cache.serializable_classes', false);
        config()->set('cache.stores.manual-file', ['driver' => 'file', 'path' => $this->docsPath . '/.cache']);
        config()->set('manual.cache_store', 'manual-file');
        $this->writeDoc('index.md', '# Home');
        $this->get('/manual')->assertOk();

        $writes = 0;
        Event::listen(KeyWritten::class, function () use (&$writes): void {
            $writes++;
        });

        $this->get('/manual')->assertOk()->assertSee('Home');
        $this->assertSame(0, $writes);
    }

    public function test_content_errors_are_not_mistaken_for_cache_failures(): void {
        $calls = 0;
        $messages = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$messages): void {
            $messages[] = $event->message;
        });

        try {
            app(ManualCache::class)->remember('x', function () use (&$calls): never {
                $calls++;

                throw new DuplicateRouteException('dup');
            });
        } catch (DuplicateRouteException) {
        }

        $this->assertSame(1, $calls);
        $this->assertSame([], $messages);
    }

    public function test_navigation_is_intact_when_the_cache_cannot_be_written(): void {
        $this->app['cache']->extend('readonly', fn($app) => $app['cache']->repository(new class extends ArrayStore {
            public function put($key, $value, $seconds): bool {
                throw new RuntimeException('disk full');
            }
        }));
        config()->set('cache.stores.readonly', ['driver' => 'readonly']);
        config()->set('manual.cache_store', 'readonly');
        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('a.md', '# A');

        $this->assertSame(['Início', 'A'], array_column(app(ManualRepository::class)->page('')->navigation, 'label'));
    }

    public function test_expired_keys_leave_the_registry(): void {
        $cache = app(ManualCache::class);
        $cache->remember('manual:antiga', fn(): string => 'a');
        cache()->store('array')->forever(
            'manual:registry:' . sha1((string) config('app.key')),
            ['manual:antiga' => time() - 1, 'manual:eterna' => true],
        );
        $cache->remember('manual:nova', fn(): string => 'b');

        $this->assertSame(['manual:eterna', 'manual:nova'], $cache->trackedKeys());
    }

    public function test_build_reports_broken_links(): void {
        $this->writeDoc('index.md', "# Home\n\n[ok](guia.md) [quebrado](não-existe.md) [fora](https://example.com/x.md)");
        $this->writeDoc('guia.md', '# Guia');

        $this->artisan('manual:build')
            ->expectsOutputToContain('Broken link in "index.md": não-existe.md')
            ->assertSuccessful();
    }

    public function test_a_link_to_a_missing_file_does_not_affect_the_other_pages(): void {
        $this->writeDoc('a.md', '# A');

        if (! @symlink($this->docsPath . '/apagado.md', $this->docsPath . '/atalho.md')) {
            $this->markTestSkipped('The filesystem does not allow symlink creation in this environment.');
        }

        // Some versions of Symfony Finder skip the link, others return it.
        $this->get('/manual/a')->assertOk();
    }

    public function test_the_port_of_the_visitor_never_creates_cache_entries(): void {
        Route::domain('admin.app.test')->get('painel', fn(): string => '')->name('painel');
        Route::getRoutes()->refreshNameLookups();
        $this->writeDoc('a.md', "# A\n\n[p]({{ route('painel') }}) [b](a.md) porta :8080 e :64739");

        $this->get('http://localhost/manual/a')->assertSee('href="http://admin.app.test/painel"', false);
        $entries = count(app(ManualCache::class)->trackedKeys());

        foreach ([8080, 20001, 20002] as $port) {
            $this->get("http://localhost:{$port}/manual/a")
                ->assertOk()
                ->assertSee("href=\"http://admin.app.test:{$port}/painel\"", false)
                ->assertSee("href=\"http://localhost:{$port}/manual/a\"", false)
                ->assertSee('porta :8080 e :64739');
        }

        $this->assertCount($entries, app(ManualCache::class)->trackedKeys());
    }

    public function test_unknown_languages_never_create_cache_entries(): void {
        $this->writeDoc('index.md', 'texto');
        app()->setLocale('en');
        $this->get('/manual')->assertSee('Home');
        $entries = count(app(ManualCache::class)->trackedKeys());

        foreach (['x1', 'x2'] as $locale) {
            app()->setLocale($locale);
            $this->get('/manual')->assertOk();
        }

        $this->assertCount($entries, app(ManualCache::class)->trackedKeys());

        app()->setLocale('pt_BR');
        $this->get('/manual')->assertSee('Início');
    }

    public function test_formatted_paths_are_not_shared_between_visitors(): void {
        $this->writeDoc('a.md', '# A');
        $this->writeDoc('b.md', "# B\n\n[a](a.md)");

        foreach (['t1', 't2'] as $tenant) {
            url()->formatPathUsing(fn(string $path, ?object $route = null): string => $route ? '/' . $tenant . $path : $path);
            app()->forgetInstance(ManualRepository::class);
            $this->assertStringContainsString("href=\"http://localhost/{$tenant}/manual/a\"", app(ManualRepository::class)->page('b')->html);
        }
    }

    public function test_a_formatted_host_reaches_every_address(): void {
        url()->formatHostUsing(fn(string $root): string => str_replace('://', '://docs.', $root));
        $this->writeImage('a.png');
        $this->writeDoc('a.md', '# A');
        $this->writeDoc('b.md', "# B\n\n[a](a.md) ![i](@image/a.png) [s]({{ route('manual.search') }})");

        $html = (string) $this->get('http://site.test:8080/manual/b')->getContent();

        foreach (['a', '_images/a.png', '_manual/search.json'] as $path) {
            $this->assertStringContainsString('="http://docs.site.test:8080/manual/' . $path . '"', $html);
        }

        $this->assertStringNotContainsString('.invalid', $html);
    }

    public function test_a_prefix_sent_by_the_visitor_is_not_markup(): void {
        $this->writeDoc('a.md', '# A');
        $this->writeDoc('b.md', "# B\n\n[a](a.md)");

        $request = Request::create('http://localhost/manual/b');
        $request->headers->set('X-Forwarded-Prefix', '/"><img/src/onerror=alert(1)>');
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_X_FORWARDED_PREFIX);

        try {
            app()->instance('request', $request);
            $html = app(ManualRepository::class)->page('b')->html;
        } finally {
            Request::setTrustedProxies([], -1);
        }

        $this->assertStringContainsString('%22%3E%3Cimg', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function test_random_names_from_the_route_cache_keep_the_warm_cache(): void {
        $fingerprint = fn(): string => app(MarkdownHelperResolver::class)->cacheFingerprint();
        $before = $fingerprint();

        Route::get('sem-nome', fn(): string => '')->name('generated::a1B2');
        Route::get('sem-nome-no-grupo', fn(): string => '')->name('admin.generated::c3D4');
        Route::getRoutes()->refreshNameLookups();
        $this->assertSame($before, $fingerprint());

        Route::get('com-nome', fn(): string => '')->name('com-nome');
        Route::getRoutes()->refreshNameLookups();
        $this->assertNotSame($before, $fingerprint());
    }

    /**
     * Octane serves each request with a copy of the application.
     */
    public function test_services_follow_the_application_of_the_request(): void {
        $this->writeDoc('a.md', '# A');
        $worker = Container::getInstance();
        $request = clone $worker;
        $config = clone $worker->make('config');
        $config->set('manual.source_path', $this->docsPath . '/other');
        $request->instance('config', $config);
        $request->instance('url', $urls = clone $worker->make('url'));
        $urls->useOrigin('http://tenant.example');
        $this->files->ensureDirectoryExists($this->docsPath . '/other');
        $this->writeDoc('other/b.md', "# B\n\n[C](c.md)");
        $this->writeDoc('other/c.md', '# C');

        $request->instance('app', $request);
        Container::setInstance($request);

        try {
            $page = $request->make(ManualRepository::class)->page('b');
        } finally {
            Container::setInstance($worker);
        }

        $this->assertSame('B', $page->document->title);
        $this->assertStringContainsString('http://tenant.example/manual/c', $page->html);
        $this->assertSame('A', $worker->make(ManualRepository::class)->page('a')->document->title);
    }

    public function test_build_reports_images_that_cannot_be_served(): void {
        $this->writeImage('ok.png');
        $this->files->copy($this->docsPath . '/_images/ok.png', $this->docsPath . '/solta.png');
        $this->writeDoc('guia/a.md', '![1](@image/ok.png) ![2](../_images/ok.png) ![3](https://example.com/x.png) ![4](/x.png) ![5](@image/nada.png) ![6](../solta.png)');

        $this->assertSame(['guia/a.md' => ['@image/nada.png', '../solta.png']], app(ManualRepository::class)->build()['missing_images']);
        $this->artisan('manual:build')
            ->expectsOutputToContain('Missing image in "guia/a.md": @image/nada.png')
            ->expectsOutputToContain('Only images inside')
            ->assertSuccessful();
    }

    public function test_build_reports_images_written_in_another_case(): void {
        $this->writeImage('telas/ação.png');
        $this->writeDoc('a.md', '![1](@image/telas/ação.png) ![2](@image/telas/' . Normalizer::normalize('ação', Normalizer::FORM_D) . '.png) ![3](@image/telas/ação.PNG) ![4](@image/Telas/ação.png)');

        $this->assertSame(['a.md' => ['@image/telas/ação.PNG', '@image/Telas/ação.png']], app(ManualRepository::class)->build()['missing_images']);
    }

    public function test_browsers_only_download_again_what_changed(): void {
        $this->writeImage('a.png');
        $this->writeDoc('index.md', '# Home');

        $image = $this->get('/manual/_images/a.png')->assertOk();
        $this->get('/manual/_images/a.png', ['If-Modified-Since' => $image->headers->get('Last-Modified')])->assertStatus(304);

        $this->files->append($this->docsPath . '/_images/a.png', 'x');
        touch($this->docsPath . '/_images/a.png', time() - 9000);
        clearstatcache();
        $this->get('/manual/_images/a.png', [
            'If-Modified-Since' => $image->headers->get('Last-Modified'),
            'If-None-Match' => $image->headers->get('ETag'),
        ])->assertOk();

        $etag = $this->get('/manual/_manual/search.json')->assertOk()->headers->get('ETag');
        $this->get('/manual/_manual/search.json', ['If-None-Match' => $etag])->assertStatus(304);
        $this->writeDoc('b.md', '# B');
        $this->get('/manual/_manual/search.json', ['If-None-Match' => $etag])->assertOk();
    }

    public function test_images_are_private_and_not_sniffed(): void {
        $this->writeImage('FOTO.PNG');
        $response = $this->get('/manual/_images/FOTO.PNG')->assertOk();

        $this->assertSame('no-cache, private', $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_json_clients_receive_json_errors(): void {
        $this->writeDoc('index.md', '# Home');

        $this->getJson('/manual/nada')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_interface_language_is_configurable(): void {
        $this->writeDoc('index.md', '# Home');

        $this->get('/manual')->assertSee('Buscar no manual')->assertSee('lang="pt-BR"', false);

        app()->setLocale('en');
        $this->get('/manual')->assertSee('Search the manual')->assertSee('lang="en"', false);

        config()->set('manual.locale', 'pt_BR');
        $this->get('/manual')->assertSee('Buscar no manual');
    }

    public function test_clear_removes_the_entries_of_previous_releases(): void {
        config()->set('manual.cache_ttl', null);
        $this->writeDoc('index.md', '# Home');
        $this->artisan('manual:build')->assertSuccessful();
        $keys = app(ManualCache::class)->trackedKeys();
        $this->assertNotEmpty($keys);

        $this->app->setBasePath(sys_get_temp_dir() . '/releases/2');

        $this->assertSame(count($keys), app(ManualCache::class)->clear());
    }

    public function test_a_variant_of_the_same_language_comes_before_english(): void {
        app('translator')->addLines(['ui.search_label' => 'Buscar en el manual'], 'es', 'manual');

        foreach (['pt-BR' => 'pt_BR', 'pt' => 'pt_BR', 'pt_PT' => 'pt_BR', 'en-GB' => 'en', 'es_MX' => 'es', 'fr' => 'fr'] as $locale => $used) {
            app()->setLocale($locale);
            $this->assertSame($used, ManualText::locale());
        }

        app()->setLocale('es_MX');
        $this->assertSame('Buscar en el manual', ManualText::get('search_label'));
        $this->assertSame('Search results', ManualText::get('search_results'));
    }

    public function test_changed_callout_titles_reach_cached_pages(): void {
        $this->writeDoc('index.md', "# Home\n\n> [!NOTE]\n> Texto");
        $this->get('/manual')->assertSee('Nota</p>', false);

        app('translator')->addLines(['ui.callout_note' => 'Observação'], 'pt_BR', 'manual');

        $this->get('/manual')->assertSee('Observação</p>', false);
    }

    public function test_scripts_carry_the_nonce_of_the_content_security_policy(): void {
        $this->writeDoc('index.md', '# Home');
        config()->set('manual.assets.js', ['/extra.js']);
        Vite::useCspNonce('abc');
        $html = (string) $this->get('/manual')->getContent();

        $this->assertSame(3, substr_count($html, '<script'));
        $this->assertSame(3, substr_count($html, 'nonce="abc"'));
    }

    public function test_texts_without_a_translation_appear_in_english(): void {
        $this->writeDoc('index.md', '# Home');
        config()->set('manual.locale', 'es');
        config()->set('app.fallback_locale', 'es');
        app('translator')->setFallback('es');
        app('translator')->addLines(['ui.script.close' => 'Cerrar'], 'es', 'manual');

        $this->get('/manual')->assertSee('Search the manual')->assertDontSee('manual::ui');
        $this->assertSame('Cerrar', ManualText::forScript()['close']);
        $this->assertSame('Copied', ManualText::forScript()['copied']);
    }

    public function test_no_page_depends_on_external_resources(): void {
        $this->writeDoc('index.md', '# Home');

        foreach (['/manual', '/manual/nada'] as $path) {
            $this->assertDoesNotMatchRegularExpression(
                '~(?:src|href)="(?:https?:)?//(?!localhost)~',
                (string) $this->get($path)->getContent(),
            );
        }
    }
}
