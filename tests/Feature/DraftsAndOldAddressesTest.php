<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\ManualRepository;
use AffonsoPaulo\Manual\Tests\ReadsPages;
use AffonsoPaulo\Manual\Tests\TestCase;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Drafts, and the addresses that a page had before.
 */
final class DraftsAndOldAddressesTest extends TestCase {
    use ReadsPages;

    public function test_a_draft_only_exists_while_debugging(): void {
        $this->writeDoc('index.md', "# A\n\n[r](guia/r.md)\n\n[!CARDS from=recent]");
        $this->writeDoc('guia/index.md', '# Guia');
        $this->writeDoc('guia/r.md', "---\ndraft: true\nupdated: 2026-01-01\nredirect_from: velho\n---\n# Segredinho");

        $this->get('/manual/guia/r')->assertOk()->assertSee('Rascunho: esta página');
        $this->get('/manual')->assertSee('Segredinho')->assertDontSee('Rascunho: esta página');
        $this->assertSame(['link to a draft, which will not work after publishing: guia/r.md'], $this->warnings('index.md'));
        $this->artisan('manual:build')->expectsOutputToContain('Draft, which only appears while APP_DEBUG is on: guia/r.md');

        config()->set('app.debug', false);
        $this->get('/manual/guia/r')->assertNotFound()->assertDontSee('Segredinho');
        $this->get('/manual/velho')->assertNotFound();
        $this->get('/manual')->assertDontSee('Segredinho');
        $this->get('/manual/guia')->assertDontSee('Segredinho');
        $this->getJson('/manual/_manual/search.json')->assertDontSee('Segredinho');
        $this->assertSame(['broken link: guia/r.md'], $this->warnings('index.md'));
    }

    public function test_the_middleware_of_a_draft_still_protects_its_section(): void {
        config()->set('app.debug', false);
        $this->writeDoc('index.md', '# A');
        $this->writeDoc('notas/index.md', "---\ndraft: true\nmiddleware: auth\n---\n# Notas");
        $this->writeDoc('notas/b.md', '# Segredo');

        $this->getJson('/manual/notas/b')->assertUnauthorized();
    }

    public function test_a_translation_in_draft_shows_the_page_of_the_other_language(): void {
        config()->set(['manual.languages' => ['pt_BR', 'en'], 'app.debug' => false]);
        $this->writeDoc('pt_BR/a.md', "---\ndraft: true\n---\n# Rascunhado");
        $this->writeDoc('en/a.md', '# Finished');

        $this->get('/manual/a')->assertOk()->assertSee('Finished')->assertDontSee('Rascunhado');
        config()->set('app.debug', true);
        $this->get('/manual/a')->assertSee('Rascunhado');
    }

    public function test_make_creates_a_draft(): void {
        $this->artisan('manual:make', ['name' => 'a', '--draft' => true])->assertSuccessful();

        $this->assertStringContainsString("draft: true\n", $this->readDoc('a.md'));
        $this->get('/manual/a')->assertSee('Rascunho');
    }

    public function test_an_old_address_leads_to_the_page(): void {
        $this->writeDoc('novo/a.md', "---\nredirect_from: [/velho/a/, 2024, ação]\n---\n# A");
        $this->writeDoc('z.md', "---\nredirect_from: [z, novo/a, velho/a]\n---\n# B");

        foreach (['velho/a', '2024', 'a%C3%A7%C3%A3o'] as $old) {
            $this->get('/manual/' . $old)->assertRedirect('/manual/novo/a');
        }

        $this->assertSame([], $this->warnings('novo/a.md'));
        $warnings = $this->warnings('z.md');
        $this->assertStringContainsString('"redirect_from: z" is the current address', $warnings[0]);
        $this->assertStringContainsString('"redirect_from: novo/a" does nothing, because that address leads to "novo/a.md"', $warnings[1]);
    }

    #[DataProvider('invalidOldAddresses')]
    public function test_an_invalid_old_address_is_an_error(string $value): void {
        $this->writeDoc('a.md', "---\nredirect_from: $value\n---\n# A");
        $this->assertStringContainsString('redirect_from', app(ManualRepository::class)->build()['errors'][0]->message);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidOldAddresses(): iterable {
        yield 'root' => ['/'];
        yield 'empty' => ["['a', '']"];
        yield 'object' => ['[{a: b}]'];
    }

    public function test_an_old_address_runs_the_middleware_of_the_page(): void {
        Gate::define('notas', fn(GenericUser $user): bool => $user->getAuthIdentifier() === 1);
        $this->writeDoc('index.md', '# A');
        $this->writeDoc('notas/index.md', "---\nmiddleware: [auth, can:notas]\nredirect_from: velho\n---\n# Notas");

        $this->getJson('/manual/velho')->assertUnauthorized();
        $this->actingAs(new GenericUser(['id' => 2]))->get('/manual/velho')->assertForbidden();
        $this->actingAs(new GenericUser(['id' => 1]))->get('/manual/velho')->assertRedirect('/manual/notas');
    }

    public function test_a_draft_does_not_break_the_manual(): void {
        $this->writeDoc('index.md', "[r]({{ doc('r') }})");
        $this->writeDoc('ok.md', "---\nkey: ok\n---\n# Ok");
        $this->writeDoc('r.md', "---\nkey: r\ndraft: true\n---\n[!INCLUDE file=falta.md]");
        $this->writeDoc('_includes/falta.md', 'x');

        $this->assertSame(['link to a draft, which takes this page down after publishing: r.md'], $this->warnings('index.md'));

        $this->writeDoc('index.md', "[ok]({{ doc('ok') }})");
        unlink($this->docsPath . '/_includes/falta.md');
        config()->set('app.debug', false);
        $this->assertSame([], app(ManualRepository::class)->build()['errors']);
    }

    public function test_old_addresses_are_read_as_people_write_them(): void {
        $this->writeDoc('novo.md', "---\nredirect_from: [guia/velho.md, /manual/antigo, 'https://x.test/manual/Guia%20A?b=1', 2024]\n---\n# N");

        foreach (['guia/velho', 'antigo', 'Guia%20A', '2024'] as $address) {
            $this->get('/manual/' . $address)->assertRedirect('/manual/novo');
        }

        // YAML turns the date into a number of seconds, and drops the last zero.
        foreach (['2024-01-01', '1.10', '[2.0]'] as $value) {
            $this->writeDoc('novo.md', "---\nredirect_from: $value\n---\n# N");
            $this->get('/manual/novo')->assertStatus(500)->assertSee('need quotes');
        }

        $this->writeDoc('novo.md', "---\nredirect_from: [velho/index.md, 1.guia/2.intro.md]\n---\n# N");
        $this->get('/manual/velho')->assertRedirect('/manual/novo');
        $this->get('/manual/guia/intro')->assertRedirect('/manual/novo');
    }

    public function test_a_renamed_folder_keeps_the_links_to_its_pages(): void {
        $this->writeDoc('pedidos/index.md', "---\nredirect_from: [compras, antigo/compras]\n---\n# P");
        $this->writeDoc('pedidos/rastrear.md', '# R');
        $this->writeDoc('pedidos/dentro/index.md', "---\nmiddleware: auth\n---\n# D");
        $this->writeDoc('outra.md', "---\nredirect_from: compras/outra\n---\n# O");
        $this->writeDoc('a.md', '[a](/manual/compras/rastrear) [b](/manual/compras/nada)');

        $this->get('/manual/compras')->assertRedirect('/manual/pedidos');
        $this->get('/manual/compras/index')->assertRedirect('/manual/pedidos');
        $this->get('/manual/compras/rastrear')->assertRedirect('/manual/pedidos/rastrear');
        $this->get('/manual/antigo/compras/rastrear')->assertRedirect('/manual/pedidos/rastrear');
        $this->get('/manual/compras/outra')->assertRedirect('/manual/outra');
        $this->get('/manual/compras/nada')->assertNotFound();
        $this->writeDoc('curto/index.md', "---\nslug: outro\nredirect_from: longo\n---\n# C");
        $this->writeDoc('curto/novo.md', "---\nredirect_from: curto/velho\n---\n# N");
        $this->get('/manual/longo/novo')->assertRedirect('/manual/curto/novo');
        $this->get('/manual/longo/velho')->assertRedirect('/manual/curto/novo');
        $this->writeDoc('volta/index.md', "---\nredirect_from: [volta/x, volta]\n---\n# V");
        $this->get('/manual/volta/x/x/x')->assertNotFound();
        $this->assertStringNotContainsString('pedidos/dentro', (string) $this->get('/manual/compras/dentro')->headers->get('Location'));
        $this->assertSame(['broken link: /manual/compras/nada'], $this->warnings('a.md'));
    }

    public function test_a_folder_moved_into_itself_does_not_redirect_forever(): void {
        $this->writeDoc('guia/antigo/index.md', "---\nredirect_from: guia\n---\n# G");
        $this->writeDoc('guia/antigo/a.md', '# A');
        $this->writeDoc('b/index.md', "---\nredirect_from: c\n---\n# B");
        $this->writeDoc('c/d/index.md', "---\nredirect_from: b\n---\n# D");

        $this->get('/manual/guia/a')->assertRedirect('/manual/guia/antigo/a');
        $this->get('/manual/guia/nada')->assertNotFound();
        $this->get('/manual/c/nada')->assertNotFound();
    }

    public function test_a_link_to_the_old_name_of_a_page_suggests_the_new_one(): void {
        $this->writeDoc('guia/2.atendimento.md', "---\nredirect_from: guia/chat\n---\n# A");
        $this->writeDoc('guia/a.md', '[x](chat.md)');

        $this->assertSame(['broken link: chat.md. Did you mean "atendimento.md"?'], $this->warnings('guia/a.md'));
    }

    public function test_an_old_address_in_one_language_is_enough(): void {
        config()->set('manual.languages', ['en', 'pt_BR']);
        // The section moved in one file, and then the page in another one. The position may differ.
        $this->writeDoc('en/1.refunds/index.md', '# Refunds');
        $this->writeDoc('pt_BR/refunds/index.md', "---\nredirect_from: returns\n---\n# Reembolsos");
        $this->writeDoc('en/1.refunds/receive.md', "---\nredirect_from: refunds/accept\n---\n# Receive\n\n[Old](accept.md) [older](/manual/returns/accept)");
        $this->writeDoc('pt_BR/refunds/receive.md', '# Receber');

        foreach (['en', 'pt_BR'] as $language) {
            foreach (['returns/accept', 'refunds/accept'] as $address) {
                app()->forgetScopedInstances();
                $this->get('/manual/' . $address . '?manual_language=' . $language)->assertRedirect();
                $this->get('/manual/' . $address)->assertRedirect('/manual/refunds/receive');
            }
        }

        $this->artisan('manual:build')->expectsOutputToContain('broken link in line 6: accept.md. Did you mean "receive.md"?')->doesntExpectOutputToContain('does nothing')->doesntExpectOutputToContain('returns/accept')->assertSuccessful();
    }

    public function test_a_page_of_another_language_comes_before_an_old_address(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/novo.md', "---\nredirect_from: velho\n---\n# N");
        $this->writeDoc('en/velho.md', '# Old');

        $this->get('/manual/velho')->assertOk()->assertSee('Old');
        $this->assertStringContainsString('that address leads to "en/velho.md"', $this->warnings('novo.md')[0]);
    }
}
