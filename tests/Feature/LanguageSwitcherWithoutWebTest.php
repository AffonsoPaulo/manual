<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use ServeraCloud\Manual\Tests\TestCase;

final class LanguageSwitcherWithoutWebTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);
        $app['config']->set('manual.middleware', []);
        $app['config']->set('manual.route_prefix', '');
        $app['config']->set('manual.languages', ['pt_BR', 'en']);
    }

    public function test_the_choice_works_without_the_web_middleware_and_without_a_prefix(): void {
        $this->writeDoc('pt_BR/a.md', '# Página');
        $this->writeDoc('en/a.md', '# Page');

        $this->get('/a?manual_language=en')->assertRedirect('/a')->assertPlainCookie('manual_language', 'en');
        $this->withUnencryptedCookie('manual_language', 'en')->get('/a')->assertOk()->assertSee('Page')->assertDontSee('Página');
    }
}
