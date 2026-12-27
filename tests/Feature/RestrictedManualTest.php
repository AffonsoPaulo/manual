<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Closure;
use Illuminate\Http\Request;
use ServeraCloud\Manual\Tests\TestCase;

final class RestrictedManualTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);
        $app['router']->aliasMiddleware('restricted', DenyEveryone::class);
        $app['config']->set('manual.middleware', ['web', 'restricted']);
    }

    public function test_the_middleware_protects_pages_images_and_search(): void {
        $this->writeDoc('index.md', '# Segredo');
        $this->writeImage('foto.png');

        foreach (['', '/nada', '/_images/foto.png', '/_manual/search.json'] as $path) {
            $this->get('/manual' . $path)->assertForbidden()->assertDontSee('Segredo');
        }

        // Styles and scripts belong to the package and carry no content of the manual.
        $this->get('/manual/_manual/assets/layout.css')->assertOk();
    }
}

final class DenyEveryone {
    public function handle(Request $request, Closure $next): never {
        abort(403);
    }
}
