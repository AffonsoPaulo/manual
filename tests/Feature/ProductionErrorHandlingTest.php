<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Tests\TestCase;

final class ProductionErrorHandlingTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);

        $app['config']->set('app.debug', false);
    }

    public function test_details_are_hidden_when_debug_is_disabled(): void {
        $this->writeDoc('index.md', "# Home\n");
        $this->writeDoc('broken.md', "---\norder: [foo\n---\n# Broken");

        $this->get('/manual/broken')
            ->assertStatus(500)
            ->assertSee('Não foi possível exibir esta página')
            ->assertSee('Tente de novo mais tarde.')
            ->assertDontSee('Invalid YAML front matter')
            ->assertDontSee('broken.md');
        $this->getJson('/manual/broken')->assertStatus(500)->assertExactJson(['message' => __('manual::ui.error_public')]);
        $this->get('/manual')->assertOk()->assertDontSee('broken.md');
    }
}
