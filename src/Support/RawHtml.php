<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Support;

use DOMDocument;
use DOMText;

/**
 * Finished HTML, such as a view or an icon, kept out of the DOM of a page. The parser of PHP knows HTML 4 and
 * would change it. A marker takes its place until the page is text again.
 */
final class RawHtml {
    private readonly string $id;

    /** @var array<string, string> */
    private array $pieces = [];

    public function __construct() {
        $this->id = 'manual-raw-' . bin2hex(random_bytes(8)) . '-';
    }

    public function node(DOMDocument $dom, string $html): DOMText {
        $marker = $this->id . count($this->pieces) . ';';
        // A piece may hold others, which are all older.
        $this->pieces[$marker] = $this->restore($html);

        return $dom->createTextNode($marker);
    }

    public function restore(string $html): string {
        return strtr($html, $this->pieces);
    }
}
