<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Tests;

use AffonsoPaulo\Manual\Services\ManualRepository;

/**
 * What the author and the reader see of a page.
 */
trait ReadsPages {
    protected function defineEnvironment($app): void {
        parent::defineEnvironment($app);
        $app['router']->get('/manual/api', fn(): string => 'x');
    }

    /**
     * @return list<string>
     */
    private function warnings(string $page): array {
        // The line of a link has a test of its own.
        return preg_replace('/^(broken link|missing image|missing file) in line \d+:/', '$1:', app(ManualRepository::class)->build()['warnings'][$page] ?? []);
    }

    private function html(string $markdown): string {
        $this->writeDoc('index.md', $markdown);

        return app(ManualRepository::class)->page('')->html;
    }

    /**
     * @return list<string>
     */
    private function warningsWithLines(string $page): array {
        return app(ManualRepository::class)->build()['warnings'][$page] ?? [];
    }

    private function version(string $html): string {
        preg_match('/data-debug="(\w+)"/', $html, $matches);

        return $matches[1] ?? '';
    }
}
