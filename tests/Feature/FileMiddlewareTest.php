<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Feature;

use AffonsoPaulo\Manual\Services\Files\FileRules;
use AffonsoPaulo\Manual\Tests\TestCase;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

final class FileMiddlewareTest extends TestCase {
    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void {
        parent::setUp();

        config()->set('app.debug', false);
        Route::get('/login', fn(): string => 'login')->name('login');
        Gate::define('contratos', fn(GenericUser $user): bool => $user->getAuthIdentifier() === 1);

        $this->writeDoc('index.md', '# Home');
        $this->writeDoc('_files/guia.csv', 'a');
        $this->writeDoc('_files/financeiro/index.md', "---\nmiddleware: auth\nfiles:\n  contrato.csv: can:contratos\n---\n");
        $this->writeDoc('_files/financeiro/tabela.csv', 'a');
        $this->writeDoc('_files/financeiro/contrato.csv', 'a');
        $this->writeDoc('_files/financeiro/2026/janeiro.csv', 'a');
    }

    private function signIn(int $id): void {
        $this->actingAs(new GenericUser(['id' => $id]));
    }

    public function test_the_rule_of_a_folder_is_for_everything_in_it(): void {
        $this->get('/manual/_files/guia.csv')->assertOk();

        foreach (['tabela.csv', 'contrato.csv', '2026/janeiro.csv', 'nada.csv', 'index.md'] as $file) {
            $this->get('/manual/_files/financeiro/' . $file)->assertRedirect('/login');
        }

        $this->signIn(2);
        $this->get('/manual/_files/financeiro/tabela.csv')->assertOk();
        $this->get('/manual/_files/financeiro/2026/janeiro.csv')->assertOk();
        $this->get('/manual/_files/financeiro/contrato.csv')->assertForbidden();
        // Its rules are not a file to download.
        $this->get('/manual/_files/financeiro/index.md')->assertNotFound();

        $this->signIn(1);
        $this->get('/manual/_files/financeiro/contrato.csv')->assertOk();
    }

    public function test_another_way_to_write_the_address_is_not_a_way_in(): void {
        foreach (['Financeiro/tabela.csv', 'financeiro/TABELA.csv', 'financeiro%5Ctabela.csv', 'financeiro./tabela.csv', 'financeiro/tabela.csv.', 'financeiro/tabela.csv%20', 'financeiro/tabela.csv::$DATA', 'x/../financeiro/tabela.csv', './financeiro/tabela.csv', 'financeiro//tabela.csv', 'FINANC~1/tabela.csv'] as $path) {
            $this->assertNotSame(200, $this->get('/manual/_files/' . $path)->getStatusCode(), $path);
        }

        $this->signIn(2);

        foreach (['financeiro/CONTRATO.csv', 'financeiro/contrato.csv.', 'financeiro/contrato.csv%20', 'financeiro/contrato.csv::$DATA', 'financeiro/CONTRA~1.CSV'] as $path) {
            $this->assertNotSame(200, $this->get('/manual/_files/' . $path)->getStatusCode(), $path);
        }
    }

    public function test_the_rules_are_for_every_language(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $this->writeDoc('pt_BR/index.md', '# A');
        $this->writeDoc('en/index.md', '# A');
        $this->writeDoc('en/_files/financeiro/tabela.csv', 'en');
        $this->writeDoc('en/_files/guia.csv', 'en');
        $this->writeDoc('pt_BR/_files/index.md', "---\nfiles:\n  guia.csv: [auth, can:contratos]\n---\n");

        foreach (['financeiro/tabela.csv', 'guia.csv'] as $file) {
            foreach (['pt_BR', 'en'] as $language) {
                $this->get('/manual/_files/' . $file . '?manual_language=' . $language)->assertRedirect('/login');
            }
        }
    }

    public function test_images_have_rules_too(): void {
        foreach (['tela.png', 'tela.dark.png', 'livre.png'] as $name) {
            $this->writeDoc('_media/' . $name, (string) base64_decode(self::PNG));
        }

        $this->writeDoc('_media/index.md', "---\nfiles:\n  tela.png: auth\n---\n");
        $this->get('/manual/_media/tela.png')->assertRedirect('/login');
        $this->get('/manual/_media/tela.dark.png')->assertRedirect('/login');
        $this->get('/manual/_media/livre.png')->assertOk();
    }

    public function test_one_folder_may_be_inside_the_other(): void {
        config()->set('manual.media.path', '_files/financeiro');
        $this->writeDoc('_files/financeiro/2026/tela.png', (string) base64_decode(self::PNG));

        $this->assertSame(['auth'], app(FileRules::class)->of('_files/financeiro', '_files/financeiro/2026/tela.png'));

        $this->writeDoc('_files/index.md', "---\nmiddleware: can:contratos\n---\n");
        $this->assertSame(['can:contratos', 'auth'], app(FileRules::class)->of('_files/financeiro', '_files/financeiro/2026/tela.png'));
    }

    public function test_the_build_knows_the_middleware_of_the_configuration(): void {
        config()->set('manual.middleware', ['web', 'auth']);
        $this->writeDoc('_media/a.png', (string) base64_decode(self::PNG));
        $this->writeDoc('_media/index.md', "---\nfiles:\n  A.png: [auth, can:contratos]\n---\n");
        $this->writeDoc('restrita.md', "---\nmiddleware: can:contratos\n---\n# R\n\n![a](@media/a.png)");
        $this->writeDoc('com-login.md', "---\nmiddleware: auth\n---\n# L\n\n[g](@file/guia.csv)");

        $this->artisan('manual:build')
            ->doesntExpectOutputToContain('some readers')
            ->doesntExpectOutputToContain('only used')
            ->doesntExpectOutputToContain('protects nothing')
            ->assertSuccessful();
    }

    public function test_the_subtitles_follow_the_rule_of_the_video(): void {
        $this->writeDoc('_media/tour.vtt', "WEBVTT\n");
        $this->get('/manual/_media/tour.vtt')->assertOk();

        $this->writeDoc('_media/index.md', "---\nfiles:\n  tour.mp4: auth\n---\n");
        $this->get('/manual/_media/tour.vtt')->assertRedirect('/login');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mistakes(): array {
        return [
            'invalid YAML' => ["---\nmiddleware: [auth\n---\n"],
            'no closing line' => ["---\nmiddleware: auth\n"],
            'files without the closing line' => ["---\nfiles:\n  a.csv: auth\n"],
            'files without the lines' => ["files:\n  a.csv: auth\n"],
            'files after the settings' => ["---\nmiddleware: auth\n---\nfiles:\n  a.csv: can:contratos\n"],
            'text' => ["# Financeiro\n"],
            'without value' => ["---\nfiles:\n  a.csv:\n---\n"],
            'list' => ["---\nfiles:\n  - a.csv\n---\n"],
            'another folder' => ["---\nfiles:\n  x/a.csv: auth\n---\n"],
            'unknown field' => ["---\nfile:\n  a.csv: auth\n---\n"],
            'typing mistake' => ["---\nmidleware: auth\n---\n"],
            'nested' => ["---\nfiles:\n  a.csv:\n    middleware: auth\n---\n"],
        ];
    }

    #[DataProvider('mistakes')]
    public function test_a_rule_with_a_mistake_closes_the_folder(string $index): void {
        $this->writeDoc('_files/x/index.md', $index);
        $this->writeDoc('_files/x/a.csv', 'a');
        $this->signIn(1);

        $this->get('/manual/_files/x/a.csv')->assertForbidden();
        $this->get('/manual/_files/guia.csv')->assertOk();
        $this->artisan('manual:build')->expectsOutputToContain('nobody can open what is in this folder')->assertFailed();
    }

    public function test_the_build_tells_what_the_rules_forget(): void {
        $this->writeDoc('_media/a.png', (string) base64_decode(self::PNG));
        $this->writeDoc('_media/index.md', "---\nmiddleware: auth\n---\n");
        $this->writeDoc('_files/aberto.csv', 'a');
        $this->writeDoc('_files/index.md.txt', 'a');
        $this->writeDoc('_files/interno.csv', 'a');
        $this->writeDoc('_files/index.md', "---\nfiles:\n  aberto.csv: []\n  nada.csv: naoexiste\n---\n");
        $this->writeDoc('livre.md', '# L ![a](@media/a.png) [g](@file/guia.csv)');
        $this->writeDoc('restrita.md', "---\nmiddleware: [auth, can:contratos]\n---\n# R ![a](@media/a.png)\n\n[g](@file/guia.csv) [i](@file/interno.csv) [a](@file/aberto.csv) [t](@file/financeiro/tabela.csv)");

        $this->artisan('manual:build')
            ->expectsOutputToContain('"_files/interno.csv" is only used in restricted pages, but everyone who opens the manual can open it. Restrict it in "_files/index.md", below "files": interno.csv: [auth, \'can:contratos\'].')
            ->expectsOutputToContain('livre.md: some readers of this page cannot open "_media/a.png", which has the middleware "auth".')
            ->expectsOutputToContain('there is no "nada.csv" in this folder')
            ->expectsOutputToContain('there is no middleware named "naoexiste"')
            ->expectsOutputToContain('"_files/index.md.txt" protects nothing')
            ->doesntExpectOutputToContain('"_files/guia.csv" is only')
            ->doesntExpectOutputToContain('"_files/aberto.csv" is only')
            ->doesntExpectOutputToContain('"_files/financeiro/tabela.csv" is only')
            ->doesntExpectOutputToContain('restrita.md: some readers')
            ->assertSuccessful();
    }
}
