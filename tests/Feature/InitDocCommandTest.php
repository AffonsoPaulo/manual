<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use ServeraCloud\Manual\Services\ManualRepository;
use ServeraCloud\Manual\Tests\TestCase;

final class InitDocCommandTest extends TestCase {
    public function test_it_creates_the_default_manual_scaffold_in_an_absolute_source_path(): void {
        $this->artisan('manual:init')
            ->expectsOutputToContain('Manual scaffold complete')
            ->assertSuccessful();

        $this->assertFileExists($this->docsPath . '/index.md');
        $this->assertFileExists($this->docsPath . '/guia/index.md');
        $this->assertFileExists($this->docsPath . '/guia/como-escrever.md');
        $this->assertDirectoryExists($this->docsPath . '/_images');
    }

    public function test_it_creates_the_default_manual_scaffold_in_a_relative_source_path(): void {
        $relativePath = 'docs/manual-' . uniqid();
        $this->useManualSourcePath($relativePath);

        try {
            $this->artisan('manual:init')
                ->expectsOutputToContain('Manual scaffold complete')
                ->assertSuccessful();

            $this->assertFileExists($this->docsPath . '/index.md');
            $this->assertFileExists($this->docsPath . '/guia/como-escrever.md');
        } finally {
            $this->files->deleteDirectory($this->docsPath);
        }
    }

    public function test_it_skips_existing_files_and_only_overwrites_known_targets_with_force(): void {
        $this->writeDoc('index.md', "# Custom Home\n");
        $this->writeDoc('custom.md', "# Keep Me\n");

        $this->artisan('manual:init')
            ->expectsOutputToContain('skipped')
            ->assertSuccessful();

        $this->assertStringContainsString('Custom Home', $this->readDoc('index.md'));
        $this->assertSame("# Keep Me\n", $this->readDoc('custom.md'));

        $this->artisan('manual:init', ['--force' => true])
            ->expectsOutputToContain('overwritten')
            ->assertSuccessful();

        $this->assertStringNotContainsString('Custom Home', $this->readDoc('index.md'));
        $this->assertSame("# Keep Me\n", $this->readDoc('custom.md'));
    }

    public function test_it_explains_when_the_folder_cannot_be_created(): void {
        $this->files->put($this->docsPath . '/arquivo', '');
        config()->set('manual.source_path', $this->docsPath . '/arquivo');

        $this->artisan('manual:init')->expectsOutputToContain('could not be created')->assertFailed();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    #[DataProvider('scaffolds')]
    public function test_every_scaffold_builds_without_broken_links(string $locale, array $options, string $page): void {
        config()->set('manual.locale', $locale);

        $this->artisan('manual:init', $options)->expectsOutputToContain('/manual')->assertSuccessful();
        $this->assertFileExists($this->docsPath . '/' . $page);
        $result = app(ManualRepository::class)->build();
        $this->assertSame([], $result['warnings']);
        $this->assertSame([], $result['errors']);
        $this->artisan('manual:build')->expectsOutputToContain('Manual build complete')->assertSuccessful();
    }

    public static function scaffolds(): iterable {
        yield 'portuguese' => ['pt_BR', [], 'guia/como-escrever.md'];
        yield 'english' => ['en', [], 'guide/writing-pages.md'];
        yield 'language without a starter' => ['fr', [], 'guide/writing-pages.md'];
        yield 'reference in portuguese' => ['pt_BR', ['--reference' => true], 'style/appearance.md'];
        yield 'reference in english' => ['en', ['--reference' => true], 'style/appearance.md'];
    }

    public function test_the_reference_copies_the_images_of_every_language_to_the_shared_folder(): void {
        config()->set('manual.languages', ['pt_BR', 'en']);
        $stubs = dirname(__DIR__, 2) . '/src/Console/stubs/reference/';

        $this->artisan('manual:init', ['--reference' => true])->assertSuccessful();

        foreach (['pt_BR/_images/busca.webp', 'en/_images/search.dark.webp', 'en/_images/icons/gear.svg'] as $image) {
            $this->assertFileEquals($stubs . $image, $this->docsPath . '/' . substr($image, strpos($image, '/') + 1));
        }

        $this->assertDirectoryDoesNotExist($this->docsPath . '/en/_images');
        $this->assertSame([], $this->buildWarnings('missing image'));
        $this->get('/manual/_images/busca.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/manual/_images/icons/gear.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        $this->assertFileEquals($stubs . 'en/_files/quick-guide.pdf', $this->docsPath . '/_files/quick-guide.pdf');
        $this->assertDirectoryDoesNotExist($this->docsPath . '/en/_files');
        $this->assertSame([], $this->buildWarnings('missing file'));
        $this->get('/manual/_files/como-buscar.mp4')->assertOk()->assertHeader('Content-Type', 'video/mp4');

        // An image of the author with the same name is kept.
        $this->files->put($this->docsPath . '/_images/busca.webp', 'mine');
        $this->artisan('manual:init', ['--reference' => true])->expectsOutputToContain('skipped _images/busca.webp')->assertSuccessful();
        $this->assertSame('mine', $this->files->get($this->docsPath . '/_images/busca.webp'));
    }

    /**
     * A page, section, table row or example added to one language has to reach the other.
     */
    public function test_the_translations_of_the_reference_have_the_same_structure(): void {
        $folder = dirname(__DIR__, 2) . '/src/Console/stubs/reference/';
        $structure = [];

        foreach (['en', 'pt_BR'] as $language) {
            foreach ($this->pages($folder . $language) as $file) {
                $text = $this->withUnixLines($file->getContents());
                preg_match_all('/^(?:order|key|icon|color)(?=:)|^#+(?= )|^ *`{3,}\w*|^\|(?: `[^`]+`)?|^\[\/?!?\w+(?: outline)?\]|^(?:-|\d+\.)(?= )/m', $text, $matches);
                $structure[$language][str_replace('\\', '/', $file->getRelativePathname())] = [...$matches[0], ...preg_grep('/^(?:order|key|icon|color): /', explode("\n", explode("\n---\n", $text)[0]))];
            }

            ksort($structure[$language]);
        }

        $this->assertSame($structure['en'], $structure['pt_BR']);
    }

    public function test_the_reference_lists_every_setting_and_theme_token(): void {
        $package = dirname(__DIR__, 2);
        $settings = [];

        foreach (require $package . '/config/manual.php' as $key => $value) {
            $isGroup = is_array($value) && $value !== [] && ! array_is_list($value);
            array_push($settings, ...($isGroup ? array_map(fn(string $name): string => $key . '.' . $name, array_keys($value)) : [$key]));
        }

        preg_match('/:root \{(.*?)\n\}/s', $this->withUnixLines($this->files->get($package . '/resources/dist/layout.css')), $root);
        preg_match_all('/^    --([a-z-]+):\s*(?:light-dark\(((?:[^(),]|\((?:[^()]|\([^()]*\))*\))+), (.+)\)|(.+));$/m', $root[1], $tokens, PREG_SET_ORDER);
        $this->assertNotEmpty($tokens);

        foreach (['en', 'pt_BR'] as $language) {
            $folder = $package . '/src/Console/stubs/reference/' . $language;
            preg_match_all('/^\| `([a-z_.]+)` \|/m', $this->withUnixLines($this->files->get($folder . '/options/configuration.md')), $listed);
            $this->assertEqualsCanonicalizing($settings, $listed[1]);

            $appearance = $this->withUnixLines($this->files->get($folder . '/style/appearance.md'));

            foreach ($tokens as $token) {
                $value = isset($token[4]) ? $token[4] : "['{$token[2]}', '{$token[3]}']";
                $this->assertMatchesRegularExpression('/^    \'' . $token[1] . '\' +=> [\'"]?' . preg_quote($value, '/') . '[\'"]?,$/m', $appearance);
            }
        }
    }

    /**
     * A table says that an option exists. The reader also needs to see it in use.
     */
    public function test_the_reference_shows_every_setting_and_page_field_in_an_example(): void {
        $package = dirname(__DIR__, 2);
        $environment = ['locale' => 'MANUAL_LOCALE', 'edit_url' => 'MANUAL_EDIT_URL', 'cache_store' => 'MANUAL_CACHE_STORE', 'domain' => 'MANUAL_DOMAIN', 'editor' => 'MANUAL_EDITOR'];

        foreach (['en', 'pt_BR'] as $language) {
            $examples = '';

            foreach ($this->pages($package . '/src/Console/stubs/reference/' . $language) as $file) {
                preg_match_all('/^(`{3,})\w*\n(.*?)^\1$/ms', $this->withUnixLines($file->getContents()), $blocks);
                $examples .= implode("\n", $blocks[2]);
            }

            foreach (require $package . '/config/manual.php' as $key => $value) {
                foreach (is_array($value) && $value !== [] && ! array_is_list($value) ? array_keys($value) : [$key] as $name) {
                    $written = isset($environment[$name]) ? $environment[$name] . '=' : "'{$name}' => ";
                    $this->assertStringContainsString($written, $examples, $language);
                }
            }

            foreach (['title', 'description', 'order', 'hidden', 'slug', 'url', 'key', 'icon', 'image', 'color', 'published', 'updated', 'page_actions', 'layout', 'middleware'] as $field) {
                $this->assertMatchesRegularExpression('/^' . $field . ': /m', $examples, $language);
            }
        }
    }

    /**
     * @return array<\Symfony\Component\Finder\SplFileInfo>
     */
    private function pages(string $folder): array {
        return array_filter($this->files->allFiles($folder), fn($file): bool => $file->getExtension() === 'md');
    }

    /**
     * Git may check the files out with Windows line endings.
     */
    private function withUnixLines(string $text): string {
        return str_replace("\r\n", "\n", $text);
    }
}
