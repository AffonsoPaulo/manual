<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Unit;

use AffonsoPaulo\Manual\Exceptions\DuplicateRouteException;
use AffonsoPaulo\Manual\Exceptions\DuplicateRouteNameException;
use AffonsoPaulo\Manual\Exceptions\InvalidFrontMatterException;
use AffonsoPaulo\Manual\Exceptions\ManualException;
use AffonsoPaulo\Manual\Exceptions\UnreadableDocumentException;
use AffonsoPaulo\Manual\Services\Content\DocumentScanner;
use AffonsoPaulo\Manual\Tests\TestCase;

final class DocumentScannerTest extends TestCase {
    /**
     * @param  class-string<ManualException>  $type
     */
    private function assertInvalid(string $type, string $message = ''): void {
        $errors = app(DocumentScanner::class)->scan()->errors;

        $this->assertCount(1, $errors);
        $this->assertSame($type, $errors[0]->type);
        $this->assertStringContainsString($message, $errors[0]->message);
    }

    public function test_it_reports_invalid_yaml_front_matter(): void {
        $this->writeDoc('broken.md', "---\norder: [foo\n---\n# Broken");

        $this->assertInvalid(InvalidFrontMatterException::class);
    }

    public function test_it_reports_duplicate_resolved_routes(): void {
        $this->writeDoc('guide/intro.md', "# Intro");
        $this->writeDoc('guide/other.md', "---\nurl: guide/intro\n---\n# Outro");

        $this->assertInvalid(DuplicateRouteException::class);
    }

    public function test_it_reports_duplicate_route_names(): void {
        $this->writeDoc('guide/intro.md', "---\nkey: guia.intro\n---\n# Intro");
        $this->writeDoc('guide/other.md', "---\nkey: guia.intro\n---\n# Outro");

        $this->assertInvalid(DuplicateRouteNameException::class);
    }

    public function test_it_validates_route_name_front_matter(): void {
        $this->writeDoc('guide/intro.md', "---\nkey:\n  nested: true\n---\n# Intro");

        $this->assertInvalid(InvalidFrontMatterException::class);
    }

    public function test_it_extracts_title_from_first_heading_when_front_matter_is_missing(): void {
        $this->writeDoc('guide/index.md', "# Guia Principal\n\nTexto.");

        $manifest = app(DocumentScanner::class)->scan();
        $document = $manifest->documentForRoute('guide');

        $this->assertNotNull($document);
        $this->assertSame('Guia Principal', $document->title);
    }

    public function test_it_reports_empty_url_front_matter(): void {
        $this->writeDoc('guide/intro.md', "---\nurl: \"\"\n---\n# Intro");

        $this->assertInvalid(InvalidFrontMatterException::class, '"url"');
    }

    public function test_it_reports_url_that_normalizes_to_root(): void {
        $this->writeDoc('guide/intro.md', "---\nurl: /\n---\n# Intro");

        $this->assertInvalid(InvalidFrontMatterException::class, '"url"');
    }

    public function test_it_reports_slug_with_path_separator(): void {
        $this->writeDoc('guide/intro.md', "---\nslug: api/v2\n---\n# Intro");

        $this->assertInvalid(InvalidFrontMatterException::class, '"slug"');
    }

    public function test_it_reports_unreadable_documents(): void {
        $path = $this->docsPath . '/secret.md';
        $this->writeDoc('secret.md', "# Segredo");

        if (! chmod($path, 0000)) {
            $this->markTestSkipped('Could not change file permissions for unreadable file test.');
        }

        clearstatcache(true, $path);

        if ((new \SplFileInfo($path))->isReadable()) {
            chmod($path, 0644);
            $this->markTestSkipped('Filesystem keeps the file readable for the current user.');
        }

        try {
            $this->assertInvalid(UnreadableDocumentException::class);
        } finally {
            chmod($path, 0644);
        }
    }
}
