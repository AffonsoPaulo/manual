<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

use DOMDocument;

final class Html {
    /**
     * The HTML of a page, inside a container.
     */
    public static function document(string $html): DOMDocument {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="manual-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_PARSEHUGE,
        );

        // Raw HTML, when allowed, may close the container early.
        $container = $dom->getElementsByTagName('div')->item(0);

        while ($container?->nextSibling !== null) {
            $container->appendChild($container->nextSibling);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }
}
