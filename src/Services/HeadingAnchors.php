<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Services;

use Illuminate\Support\Str;

/**
 * Allocates unique heading anchors for a single document, in reading order.
 */
final class HeadingAnchors {
    /**
     * Element ids used by the page layout, which headings must not shadow.
     */
    private const array RESERVED = ['manual-content', 'manual-sidebar', 'manual-search-results', 'manual-toc'];

    /** @var array<string, true> */
    private array $used = [];

    public function __construct() {
        $this->used = array_fill_keys(self::RESERVED, true);
    }

    public function allocate(string $text): string {
        $base = $this->slug($text);
        $anchor = $base;

        for ($suffix = 2; isset($this->used[$anchor]); $suffix++) {
            $anchor = $base . '-' . $suffix;
        }

        $this->used[$anchor] = true;

        return $anchor;
    }

    private function slug(string $text): string {
        $slug = Str::slug($text);

        if ($slug === '') {
            // Scripts without a Latin transliteration keep their own characters.
            $slug = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($text)), '-');
        }

        return $slug === '' ? 'section' : $slug;
    }
}
