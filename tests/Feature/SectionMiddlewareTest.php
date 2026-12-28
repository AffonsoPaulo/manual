<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\ManualServiceProvider;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;
use Symfony\Component\HttpFoundation\Response;

final class SectionMiddlewareTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();

        config()->set('app.debug', false);
        config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);
        Route::get('/login', fn(): string => 'login')->name('login');
        Gate::define('notas', fn(GenericUser $user): bool => $user->getAuthIdentifier() === 1);

        $this->writeDoc('index.md', "# Home\n\n[!CARDS from=sections]\n\n[!CARDS]\n- [Emitir](notas/emitir.md)\n- [](guia/abrir.md)\n[/CARDS]\n\nVeja [](notas/fiscal/cfop.md)\n\n[Como emitir](notas/emitir.md)");
        $this->writeDoc('guia/index.md', '# Guia');
        $this->writeDoc('guia/abrir.md', '# Abrir');
        $this->writeDoc('guia/interno.md', "---\nmiddleware: auth\ndescription: descrição interna\n---\n# Interno\n\ntexto interno");
        $this->writeDoc('notas/index.md', "---\nmiddleware: [auth, can:notas]\n---\n# Notas\n\ntexto das notas");
        $this->writeDoc('notas/emitir.md', "---\ndescription: descrição sigilosa\n---\n# Emitir\n\ntexto sigiloso");
        $this->writeDoc('notas/fiscal/cfop.md', '# CFOP');
    }

    private function signIn(int $id): void {
        $this->actingAs(new GenericUser(['id' => $id]));
    }

    public function test_a_visitor_neither_opens_nor_sees_what_is_restricted(): void {
        foreach (['notas', 'notas/emitir', 'notas/fiscal/cfop', 'guia/interno'] as $path) {
            $this->get('/manual/' . $path)->assertRedirect('/login');
        }

        $this->get('/manual')
            ->assertOk()
            ->assertSee('Abrir')
            ->assertDontSee('Notas')
            ->assertDontSee('CFOP')
            ->assertDontSee('Interno')
            ->assertDontSee('sigilosa')
            // A link written in the text stays, and works for those who can open it.
            ->assertSee('Como emitir')
            ->assertSee('Página restrita')
            ->assertDontSee('data-broken-link', false);

        $this->assertSame(['', 'guia', 'guia/abrir'], array_column($this->getJson('/manual/_manual/search.json')->json('documents'), 'path'));
        $this->get('/manual/guia/abrir')->assertDontSee('rel="next"', false);
        $this->get('/manual/nada')->assertNotFound()->assertDontSee('Notas');
    }

    public function test_each_middleware_decides(): void {
        $this->signIn(2);
        $this->get('/manual/notas/emitir')->assertForbidden()->assertDontSee('sigiloso');
        $this->get('/manual/guia/interno')->assertOk()->assertSee('texto interno');
        $this->get('/manual')->assertSee('Interno')->assertDontSee('Notas');

        $this->signIn(1);
        $this->get('/manual/notas/emitir')->assertOk()->assertSee('texto sigiloso');
        $this->get('/manual')->assertSee('Notas')->assertSee('CFOP')->assertSee('descrição sigilosa');
        $this->assertCount(7, $this->getJson('/manual/_manual/search.json')->json('documents'));
    }

    public function test_the_page_adds_to_the_section(): void {
        $this->writeDoc('notas/diretoria.md', "---\nmiddleware: " . OnlyOnMonday::class . "\n---\n# Diretoria");
        $this->signIn(1);

        $this->get('/manual/notas/diretoria')->assertStatus(418);
        $this->get('/manual/notas')->assertOk()->assertDontSee('Diretoria');
    }

    public function test_the_login_returns_to_the_page_that_was_asked_for(): void {
        $this->get('/manual/guia/interno')->assertRedirect('/login')->assertSessionHas('url.intended', url('/manual/guia/interno'));
    }

    public function test_building_the_menu_leaves_no_trace(): void {
        $this->writeDoc('a.md', "---\nmiddleware: " . LeavesTraces::class . "\n---\n# A");
        $this->writeDoc('b.md', "---\nmiddleware: 'auth:admin'\n---\n# B");
        $this->actingAs(new GenericUser(['id' => 1]), 'admin');
        config()->set('auth.defaults.guard', 'web');

        $this->withSession(['cart' => 'livro'])->get('/manual')
            ->assertOk()
            ->assertSee('/manual/b"', false)
            ->assertSessionHas('cart', 'livro')
            ->assertSessionMissing(['trace', 'url.intended', 'error']);

        $this->assertSame('web', config('auth.defaults.guard'));
    }

    public function test_a_limit_of_attempts_is_not_spent_by_the_menu(): void {
        $this->writeDoc('a.md', "---\nmiddleware: throttle:2,1\n---\n# Limitada");

        foreach (range(1, 5) as $ignored) {
            $this->get('/manual')->assertOk()->assertSee('Limitada');
        }

        $this->get('/manual/a')->assertOk();
        $this->get('/manual/a')->assertOk();
        $this->get('/manual/a')->assertTooManyRequests();
    }

    #[DataProvider('mistakes')]
    public function test_a_mistake_never_opens_the_section(string $frontMatter): void {
        $this->writeDoc('notas/index.md', str_starts_with($frontMatter, '!') ? substr($frontMatter, 1) : "---\n{$frontMatter}\n---\n# Notas");
        $this->signIn(1);

        $this->assertNotSame(200, $this->get('/manual/notas/emitir')->assertDontSee('sigiloso')->getStatusCode());
        $this->get('/manual')->assertOk()->assertDontSee('CFOP');
        $this->getJson('/manual/_manual/search.json')->assertDontSee('sigiloso');
    }

    public static function mistakes(): iterable {
        yield 'broken YAML' => ["middleware: [auth\ntitle: x"];
        yield 'another field is wrong' => ["middleware: auth\norder: x"];
        yield 'blank' => ['middleware:'];
        yield 'number' => ['middleware: 5'];
        yield 'empty name' => ["middleware: ['']"];
        yield 'missing letter' => ['midleware: auth'];
        yield 'plural' => ['middlewares: [auth]'];
        yield 'letters out of order' => ['middelware: auth'];
        yield 'two wrong letters' => ['midlewear: auth'];
        yield 'three wrong letters' => ['niddlewere: auth'];
        yield 'in quotes and misspelled' => ['"mddlewere": auth'];
        yield 'capital letter' => ['Middleware: auth'];
        yield 'unknown name' => ['middleware: autenticado'];
        yield 'text instead of a list' => ["middleware: 'auth, can:notas'"];
        yield 'without the closing line' => ["!---\nmiddleware: auth\n\n# Notas"];
        yield 'without the closing line, after other fields' => ["!---\norder: 1\nicon: receipt\n\nmiddleware: auth\n\n# Notas"];
        yield 'after the title' => ["!# Notas\n\n---\nmiddleware: auth\n---\n"];
        yield 'in a second block' => ["!---\norder: 1\n---\n---\nmiddleware: auth\n---\n# Notas"];
        yield 'inside another field' => ["description: |\n  Texto\n  middleware: auth"];
        yield 'quoted name in the page' => ["!---\n\"middleware\": auth\n\n# Notas"];
        yield 'without the opening line' => ["!middleware: [auth]\n---\n# Notas"];
        yield 'after a code block' => ["!# Notas\n\n```\nx\n```\n\n---\nmiddleware: auth\n---"];
        yield 'after a code block that never ends' => ["!```\nx\n\n---\nmiddleware: auth\n---"];
        yield 'after many lines' => ['!---' . str_repeat("\na: b\n\n- c", 5000) . "\nmiddleware: auth\n"];
        yield 'old line endings' => ["!---\rmiddleware: auth\r\r# Notas"];
        yield 'value with spaces' => ["!---\nmiddleware: can:see notes\n\n# Notas"];
        yield 'with spaces in a second block' => ["!---\norder: 1\n---\n\n---\nMiddleware: can:see notes\n---\n# Notas"];
        yield 'comment after a tab' => ["!---\nmiddleware: auth\t# only for users\n\n# Notas"];
        yield 'after a mark that is not code' => ["!```a`b\n\n---\nmiddleware: auth\n---\n\n```\nx\n```"];
        yield 'after a mark with a wide indent' => ["!Texto\n\n      ```\n\n---\nmiddleware: auth\n---\n\n```\nx\n```"];
        yield 'in code with a shorter end' => ["!````\nx\n\n---\nmiddleware: auth\n---\n```"];
        yield 'in code with another end' => ["!```\nx\n\n---\nmiddleware: auth\n---\n~~~"];
        yield 'in code with an indented end' => ["!```\nx\n\n---\nmiddleware: auth\n---\n      ```"];
        yield 'other closing line' => ["!---\nmiddleware: auth\n...\n# Notas"];
        yield 'list of fields' => ['- middleware: auth'];
        yield 'invisible mark before the name' => ["order: 1\n\u{200B}middleware: auth"];
        yield 'wide space before the name' => ["order: 1\n\u{00A0}middleware: auth"];
        yield 'in a group of fields' => ['options: {middleware: auth}'];
        yield 'in place of the title' => ['title: {middleware: auth}'];
        yield 'plural in place of the title' => ['title: {middlewares: auth}'];
        yield 'after a name of YAML' => ['title: &x {middleware: auth}'];
        yield 'after a quoted word' => ['title: "a", {middleware: auth}'];
        yield 'quoted, as the title' => ['title: "middleware": auth'];
        yield 'in place of the description' => ["description: [{\"middleware\" : auth}]"];
        yield 'invisible mark in place of the title' => ["title: { \u{200B}middleware: auth}"];
        yield 'wide space in a group of fields' => ["options:\n  \u{00A0}middleware: auth"];
        yield 'invisible mark in a group of fields' => ["options:\n  \u{200B}middleware: auth"];
        yield 'invisible mark without the closing line' => ["!---\n\u{200B}middleware: auth\n\n# Notas"];
        yield 'unknown permission' => ['middleware: can:nada'];
    }

    public function test_a_page_can_explain_the_setting(): void {
        $this->writeDoc('guia/regras.md', "# Regras\n\n```md\n---\nmiddleware: auth\n---\n```\n\n---\n\n1. Passo:\n\n    ~~~md\n    middleware: auth\n    ~~~\n\n> ```\n> middleware: auth\n> ```\n\nO campo middleware: auth restringe.\n\nMiddleware: uma camada da aplicação.");

        $this->get('/manual/guia/regras')->assertOk()->assertSee('restringe');
    }

    public function test_an_unknown_middleware_is_reported(): void {
        Exceptions::fake();
        $this->writeDoc('a.md', "---\nmiddleware: nada\n---\n# A");

        $this->get('/manual')->assertOk();
        Exceptions::assertReportedCount(1);
    }

    public function test_the_rule_is_valid_in_every_language(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# Início');
        $this->writeDoc('pt_BR/01.notas/emitir.md', "# Emitir\n\nsigiloso");
        $this->writeDoc('en/index.md', '# Home');
        $this->writeDoc('en/notas/index.md', "---\nmiddleware: auth\n---\n# Invoices");
        $this->writeDoc('en/notas/cancel.md', '# Cancel');

        $this->get('/manual/notas/emitir')->assertRedirect('/login');
        // Without a translation, the page of the other language keeps its rule.
        $this->get('/manual/notas/cancel')->assertRedirect('/login');
        $this->get('/manual')->assertDontSee('Emitir');
    }

    public function test_the_index_at_the_root_restricts_the_whole_manual(): void {
        $this->writeDoc('index.md', "---\nmiddleware: auth\n---\n# Home");

        $this->get('/manual')->assertRedirect('/login');
        $this->get('/manual/guia/abrir')->assertRedirect('/login');
        $this->get('/manual/nada')->assertNotFound()->assertDontSee('guia/abrir');

        $this->writeImage('tela.png');
        $this->get('/manual/_images/tela.png')->assertRedirect('/login');
        $this->signIn(1);
        $this->get('/manual/_images/tela.png')->assertOk();
    }

    public function test_a_translation_at_the_same_address_has_the_same_rule(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# Início');
        $this->writeDoc('pt_BR/faturas.md', "---\nurl: invoices\n---\n# Faturas");
        $this->writeDoc('pt_BR/vendas.md', '# Vendas');
        $this->writeDoc('pt_BR/Metas/a.md', '# Meta');
        $this->writeDoc('en/invoices.md', "---\nmiddleware: auth\n---\n# Invoices");
        $this->writeDoc('en/vendas/index.md', "---\nmiddleware: auth\n---\n# Sales");
        $this->writeDoc('en/metas/index.md', "---\nmiddleware: auth\n---\n# Goals");

        foreach (['invoices', 'vendas', 'Metas/a'] as $path) {
            $this->get('/manual/' . $path)->assertRedirect('/login');
        }

        $this->get('/manual')->assertOk()->assertDontSee('Faturas')->assertDontSee('Vendas')->assertDontSee('Metas/a');
    }

    public function test_the_rule_is_read_in_other_encodings(): void {
        $this->writeDoc('notas/index.md', mb_convert_encoding("---\nmiddleware: auth\n---\n# Notas", 'UTF-16LE', 'UTF-8'));

        $this->get('/manual/notas/emitir')->assertRedirect('/login');
    }

    public function test_the_first_page_of_any_language_restricts_the_images(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# Início');
        $this->writeDoc('en/index.md', "---\nmiddleware: auth\n---\n# Home");
        $this->writeImage('tela.png');

        $this->get('/manual/_images/tela.png')->assertRedirect('/login');
        $this->withCookie('manual_language', 'en')->get('/manual/_images/tela.png')->assertRedirect('/login');
    }

    public function test_a_language_without_a_folder_does_not_open_the_images(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('en/index.md', "---\nmiddleware: auth\n---\n# Home");
        $this->writeImage('tela.png');

        $this->get('/manual/_images/tela.png')->assertRedirect('/login');
        $this->get('/manual')->assertRedirect('/login');
    }

    public function test_rules_pass_from_one_shared_address_to_another(): void {
        config()->set('manual.languages', ['pt_BR', 'en', 'es']);
        $this->writeDoc('pt_BR/index.md', '# Início');
        $this->writeDoc('pt_BR/a.md', "---\nurl: um\n---\n# A");
        $this->writeDoc('en/a.md', "---\nurl: dois\n---\n# A");
        $this->writeDoc('en/b.md', "---\nurl: um\nmiddleware: auth\n---\n# B");
        $this->writeDoc('es/c.md', "---\nurl: dois\nmiddleware: 'can:notas'\n---\n# C");
        $this->signIn(2);

        $this->get('/manual/um')->assertForbidden();
        $this->get('/manual/dois')->assertForbidden();
    }

    public function test_a_middleware_of_the_group_can_be_repeated_after_another_one(): void {
        $this->writeDoc('a.md', "---\nmiddleware: [auth, web]\n---\n# A\n\nconteúdo da página");
        $this->signIn(1);

        $this->withSession(['cart' => 'livro'])->get('/manual/a')->assertOk()->assertSee('conteúdo da página')->assertSessionHas('cart', 'livro');
    }

    public function test_the_next_request_has_its_own_services(): void {
        $first = app(ManualRepository::class);
        $this->assertSame($first, app(ManualRepository::class));
        app()->forgetScopedInstances(); // What Octane does between requests.
        $this->assertNotSame($first, app(ManualRepository::class));
    }

    public function test_a_signature_opens_only_its_page(): void {
        $this->writeDoc('a.md', "---\nmiddleware: signed\n---\n# Aberta");
        $this->writeDoc('b.md', "---\nmiddleware: signed\n---\n# Fechada");

        $this->get(URL::signedRoute('manual.document', ['path' => 'a']))->assertOk()->assertSee('Aberta')->assertDontSee('Fechada');
        $this->get('/manual/b')->assertForbidden();
    }

    public function test_a_rule_is_checked_again_for_the_user_of_another_guard(): void {
        config()->set('manual.middleware', ['web', 'can:notas']);
        app('router')->setRoutes(new RouteCollection());
        (new ManualServiceProvider(app()))->boot();
        Route::get('/login', fn(): string => 'login')->name('login');
        app('router')->getRoutes()->refreshNameLookups();
        $this->writeDoc('a.md', "---\nmiddleware: ['auth:admin', 'can:notas']\n---\n# Diretoria");
        $this->actingAs(new GenericUser(['id' => 2]), 'admin');
        $this->actingAs(new GenericUser(['id' => 1]), 'web');

        $this->get('/manual')->assertOk()->assertDontSee('Diretoria');
        $this->get('/manual/a')->assertForbidden();
    }

    public function test_the_color_of_a_restricted_section_is_not_shown(): void {
        $this->writeDoc('notas/index.md', "---\nmiddleware: auth\ncolor: '#123456'\n---\n# Notas");

        $this->get('/manual')->assertDontSee('#123456');
        $this->signIn(1);
        $this->get('/manual')->assertSee('#123456');
    }

    public function test_without_a_first_page_to_open_the_visitor_is_asked_to_sign_in(): void {
        foreach (['index.md', 'guia/index.md', 'guia/abrir.md'] as $file) {
            unlink($this->docsPath . '/' . $file);
        }

        $this->get('/manual')->assertRedirect('/login');
        $this->signIn(1);
        $this->get('/manual')->assertRedirect('/manual/guia/interno');
    }

    public function test_the_same_cache_serves_readers_with_different_access(): void {
        foreach ([1, 2, 1] as $id) {
            $this->signIn($id);
            $this->assertSame($id === 1, str_contains((string) $this->get('/manual')->getContent(), 'descrição sigilosa'));
        }
    }

    public function test_build_shows_the_rules_and_the_mistakes(): void {
        $this->writeDoc('a.md', "---\nmiddleware: nada\n---\n# A");
        $this->artisan('manual:build')
            ->expectsOutputToContain('Pages with the middleware "auth, can:notas": 3')
            ->expectsOutputToContain('a.md: there is no middleware named "nada"')
            ->doesntExpectOutputToContain('there is no middleware named "auth"')
            ->assertSuccessful();
    }
}

final class OnlyOnMonday {
    public function handle(Request $request, Closure $next): Response {
        return response('volte segunda', 418);
    }
}

final class LeavesTraces {
    public function handle(Request $request, Closure $next): Response {
        $request->session()->put('trace', '1');
        $request->session()->forget('nothing');

        return redirect()->guest('/login')->with('error', 'Sem acesso');
    }
}
