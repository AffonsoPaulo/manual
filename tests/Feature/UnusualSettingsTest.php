<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Illuminate\Support\Facades\URL;
use ServeraCloud\Manual\ManualServiceProvider;
use ServeraCloud\Manual\Services\ManualCache;
use ServeraCloud\Manual\Tests\TestCase;

final class UnusualSettingsTest extends TestCase {
    public function test_the_prefix_can_have_parameters(): void {
        $this->registerWithPrefix('{conta}/ajuda');
        URL::defaults(['conta' => 'acme']);
        $this->writeDoc('index.md', "# Início\n\n[Guia](guia.md)\n\n![Foto](@image/a.png)");
        $this->writeDoc('guia.md', '# Guia rápido');
        $this->writeImage('a.png');

        $this->get('/acme/ajuda/guia')->assertOk()->assertSee('Guia rápido');
        $this->get('/acme/ajuda')->assertOk()->assertSee('/acme/ajuda/guia"', false);
        $this->get('/acme/ajuda/_images/a.png')->assertOk();
        $this->get('/acme/ajuda/_manual/assets/ui.js')->assertOk();
        $this->get('/acme/ajuda/_manual/search.json')->assertJsonCount(2, 'documents');
    }

    public function test_a_prefix_without_value_is_the_default_one(): void {
        $this->registerWithPrefix(null);

        $this->assertSame('http://localhost/manual', route('manual.document'));
    }

    public function test_a_view_without_value_is_the_default_one(): void {
        config()->set('manual.view', null);
        $this->writeDoc('index.md', '# Início');

        $this->get('/manual')->assertOk()->assertSee('manual-page');
    }

    public function test_there_are_no_buttons_without_the_scripts(): void {
        config()->set('manual.assets.enabled', false);
        $this->writeDoc('secao/a.md', '# A');
        $this->writeDoc('secao/index.md', '# Seção');

        $this->get('/manual/secao')->assertOk()->assertDontSee('data-sidebar', false)->assertDontSee('manual-nav-toggle"', false);
    }

    public function test_keys_saved_together_are_all_remembered(): void {
        $cache = app(ManualCache::class);
        $cache->remember('manual:a', fn(): int => 1);
        $cache->together(function () use ($cache): void {
            $cache->remember('manual:b', fn(): int => 1);
            $cache->together(fn() => $cache->remember('manual:c', fn(): int => 1));
        });

        $this->assertSame(['manual:a', 'manual:b', 'manual:c'], $cache->trackedKeys());
    }

    private function registerWithPrefix(?string $prefix): void {
        config()->set('manual.route_prefix', $prefix);
        app('router')->setRoutes(new \Illuminate\Routing\RouteCollection());
        (new ManualServiceProvider(app()))->boot();
        app('router')->getRoutes()->refreshNameLookups();
        app('url')->setRoutes(app('router')->getRoutes());
    }
}
