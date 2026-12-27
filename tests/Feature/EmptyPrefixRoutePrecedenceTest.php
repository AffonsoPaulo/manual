<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use ServeraCloud\Manual\Tests\TestCase;

final class EmptyPrefixRoutePrecedenceTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);

        $app['config']->set('manual.route_prefix', '');
    }

    protected function defineRoutes($router): void {
        $router->get('/parceiros/instituicao', fn() => 'rota-app');
    }

    public function test_application_routes_keep_precedence_when_prefix_is_empty(): void {
        $this->writeDoc('parceiros/instituicao.md', "# Instituição\n\nManual.");

        $this->get('/parceiros/instituicao')
            ->assertOk()
            ->assertSee('rota-app')
            ->assertDontSee('Manual.');
    }

    public function test_unknown_urls_use_the_404_page_of_the_application(): void {
        $this->get('/nada')->assertNotFound()->assertDontSee('Voltar ao início');
        $this->getJson('/nada')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
}
