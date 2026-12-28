<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SearchScriptSecurityTest extends TestCase {
    public function test_search_results_are_rendered_without_html_interpolation(): void {
        $script = file_get_contents(dirname(__DIR__, 2) . '/resources/dist/ui.js');

        $this->assertIsString($script);
        $this->assertStringContainsString('mark.textContent =', $script);
        $this->assertStringContainsString('isSafeUrl(entry.item.url)', $script);
        $this->assertDoesNotMatchRegularExpression('/innerHTML|outerHTML|insertAdjacentHTML|document\.write/', $script);
    }
}
