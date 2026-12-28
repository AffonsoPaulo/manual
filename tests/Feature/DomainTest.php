<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Checks\ConfigChecker;
use AffonsoPaulo\Manual\Support\ManualUrl;
use AffonsoPaulo\Manual\Tests\TestCase;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

final class DomainTest extends TestCase {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);

        $app['config']->set('app.url', 'https://example.test');
        $app['config']->set('manual.domain', 'help.example.test');
        $app['config']->set('manual.route_prefix', $this->name() === 'test_a_prefix_may_be_used_together' ? 'manual' : '');
        $app['config']->set('manual.links', ['Back' => '/dashboard', 'Support' => 'https://support.test/a']);
    }

    protected function defineRoutes($router): void {
        $router->get('/', fn(): string => 'app-home');
        $router->get('/orders', fn(): string => 'app-orders')->name('orders');
        $router->domain('admin.example.test')->get('/panel', fn(): string => 'panel')->name('panel');
    }

    public function test_the_manual_opens_only_in_its_domain(): void {
        $this->writeDoc('index.md', "# Start\n\nThe manual.");
        $this->writeDoc('guide.md', "# Guide\n\nThe guide.");

        $this->get('http://help.example.test/')->assertOk()->assertSee('The manual.')->assertSee('href="http://help.example.test/guide"', false);
        $this->get('http://help.example.test/guide')->assertOk()->assertSee('The guide.');
        $this->get('http://example.test/')->assertOk()->assertSee('app-home');
        $this->get('http://example.test/orders')->assertOk()->assertSee('app-orders');
        $this->get('http://example.test/guide')->assertNotFound()->assertDontSee('manual-shell');
    }

    public function test_a_missing_page_is_of_the_manual(): void {
        $this->writeDoc('index.md', '# Start');

        $this->get('http://help.example.test/nothing')->assertNotFound()->assertSee('manual-shell');
    }

    public function test_search_images_files_and_styles_open_in_the_domain(): void {
        $this->writeDoc('index.md', "# Start\n\n![a](@media/a.png) [b](@file/b.txt)");
        $this->writeImage('a.png');
        $this->writeDoc('_files/b.txt', 'text');

        $this->get('http://help.example.test:8080/')
            ->assertSee('src="http://help.example.test:8080/_media/a.png"', false)
            ->assertSee('href="http://help.example.test:8080/_files/b.txt"', false)
            ->assertSee('data-search-endpoint="http://help.example.test:8080/_manual/search.json"', false);

        foreach (['_media/a.png', '_files/b.txt', '_manual/search.json', '_manual/assets/layout.css'] as $path) {
            $this->get('http://help.example.test/' . $path)->assertOk();
        }

        // A view of the application may use the styles.
        $this->get('http://example.test/_manual/assets/layout.css')->assertOk();
    }

    public function test_links_to_the_application_leave_the_domain(): void {
        $this->writeDoc('guide.md', '# Guide');
        $this->writeDoc('index.md', <<<'MD'
            # Start

            [a]({{ route('orders') }}) [b](/orders?x=a%20b#c) [c]({{ route('panel') }}) [d](/guide) [e](/) [f](guide.md)
            MD);

        foreach (['http://help.example.test', 'https://help.example.test'] as $origin) {
            $this->get($origin)
                ->assertSee('href="https://example.test/orders"', false)
                ->assertSee('href="https://example.test/orders?x=a%20b#c"', false)
                ->assertSee('://admin.example.test/panel"', false)
                ->assertSee('href="/guide"', false)
                ->assertSee('href="/"', false)
                ->assertSee('href="' . $origin . '/guide"', false)
                ->assertSee('href="https://example.test/dashboard"', false)
                ->assertSee('href="https://support.test/a"', false);
        }

        config()->set('app.url', 'https://other.test');
        $this->get('http://help.example.test')->assertSee('href="https://other.test/orders"', false)->assertDontSee('https://example.test/orders');
    }

    public function test_links_inside_the_domain_are_checked(): void {
        $this->writeDoc('index.md', "# Start\n\n[a](guidde) [b](/guide/index) [c](guide) [d](guide/index) [e](/index)");
        $this->writeDoc('guide/index.md', "# Guide\n\n[a](../guide) [b](stepp)");

        $html = (string) $this->get('http://help.example.test')->getContent();
        $this->assertSame(1, substr_count($html, 'data-broken-link'));
        $this->assertStringContainsString('href="/guide/index"', $html);
        $this->assertStringContainsString('href="/index"', $html);
        $this->assertSame(['guide/index.md' => ['stepp'], 'index.md' => ['guidde']], $this->buildWarnings('broken link'));
    }

    public function test_a_prefix_may_be_used_together(): void {
        $this->writeDoc('index.md', '# Start');
        $this->writeDoc('guide.md', "# Guide\n\n[a](/orders) [b](/manual/nothing)");

        $this->get('http://help.example.test/manual/guide')
            ->assertOk()
            ->assertSee('href="https://example.test/orders"', false)
            ->assertSee('data-broken-link', false);
        $this->get('http://example.test/manual/guide')->assertNotFound();
        $this->artisan('manual:build')->expectsOutputToContain('/manual/nothing');
    }

    public function test_the_order_of_the_routes_is_kept_in_their_cache(): void {
        $this->writeDoc('index.md', "# Start\n\nThe manual.");
        $routes = Route::getRoutes();
        $routes->refreshNameLookups();
        Route::setCompiledRoutes(['compiled' => $routes->compile()['compiled'], 'attributes' => $routes->compile()['attributes']]);

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $route->setContainer($this->app);
        }

        $this->assertSame('manual.document', Route::getRoutes()->match(request()->create('http://help.example.test/'))->getName());
        $this->assertNull(Route::getRoutes()->match(request()->create('http://example.test/'))->getDomain());
    }

    public function test_the_login_of_the_application_returns_to_the_page(): void {
        $this->writeDoc('guide.md', "---\nmiddleware: auth\n---\n\n# Guide");
        // As in bootstrap/app.php, which runs when the kernel is made.
        $this->app->make(Kernel::class);
        (new Middleware())->redirectGuestsTo(fn(): string => config('app.url') . '/login');

        try {
            $this->get('http://help.example.test/guide')
                ->assertRedirect('https://example.test/login')
                ->assertSessionHas('url.intended', 'http://help.example.test/guide');
        } finally {
            (new Middleware())->redirectGuestsTo(fn(): string => route('login'));
        }
    }

    #[DataProvider('domains')]
    public function test_the_domain_is_read_as_people_write_it(mixed $written, ?string $expected, bool $hasWarning): void {
        config()->set('manual.domain', $written);

        $this->assertSame($expected, ManualUrl::domain());
        $this->assertSame($hasWarning, str_contains(implode("\n", $this->app->make(ConfigChecker::class)->warnings()), 'is not a domain'));
    }

    /**
     * @return array<string, array{mixed, string|null, bool}>
     */
    public static function domains(): array {
        return [
            'none' => [null, null, false],
            'empty' => ['', null, false],
            'name' => ['help.example.test', 'help.example.test', false],
            'copied from the browser' => [' https://Help.example.test/ ', 'help.example.test', false],
            'local' => ['localhost', 'localhost', false],
            'path' => ['example.test/help', null, true],
            'port' => ['help.localhost:8000', null, true],
            'parameter' => ['{client}.example.test', null, true],
            'list' => [['a.test'], null, true],
        ];
    }
}
