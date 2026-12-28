<?php

declare(strict_types=1);

namespace AffonsoPaulo\Manual\Data;

use AffonsoPaulo\Manual\Support\FileLabel;
use AffonsoPaulo\Manual\Support\NumberedName;
use AffonsoPaulo\Manual\Support\SectionColor;
use Illuminate\Support\Str;

final class NavigationNode {
    public ?DocumentDescriptor $indexDocument = null;

    /** @var array<string, self> */
    public array $children = [];

    /** @var list<DocumentDescriptor> */
    public array $documents = [];

    public function __construct(
        public string $name,
        public string $path,
    ) {
    }

    public function attach(DocumentDescriptor $document): void {
        $node = $this;
        $path = '';

        foreach ($document->directorySegments as $segment) {
            $path = ltrim($path . '/' . $segment, '/');
            $node = $node->children[$segment] ??= new self($segment, $path);
        }

        if ($document->isIndex) {
            $node->indexDocument = $document;

            return;
        }

        $node->documents[] = $document;
    }

    /**
     * @param  list<string>  $segments
     */
    public function descendant(array $segments): ?self {
        $node = $this;

        foreach ($segments as $segment) {
            $node = $node->children[$segment] ?? null;

            if ($node === null) {
                return null;
            }
        }

        return $node;
    }

    /**
     * The color of the closest section that has a valid one, from this one up.
     *
     * @param  list<string>  $segments
     * @return array{string, string}|null
     */
    public function colorOf(array $segments): ?array {
        $color = null;
        $node = $this;

        foreach ($segments as $segment) {
            $node = $node->children[$segment] ?? null;

            if ($node === null) {
                break;
            }

            $color = $node->color() ?? $color;
        }

        return $color;
    }

    /**
     * @return array{string, string}|null
     */
    public function color(): ?array {
        return SectionColor::resolve($this->indexDocument?->frontMatter['color'] ?? null);
    }

    /**
     * @param  array<string, true>  $denied  Pages whose sections are left out, by relative path.
     * @return list<array{string, string}>
     */
    public function colors(array $denied = []): array {
        if ($this->indexDocument !== null && isset($denied[$this->indexDocument->relativePath])) {
            return [];
        }

        $color = $this->color();

        return array_merge($color === null ? [] : [$color], ...array_map(fn(self $child): array => $child->colors($denied), array_values($this->children)));
    }

    public function icon(): ?string {
        return $this->indexDocument?->frontMatter['icon'] ?? null;
    }

    public function label(): string {
        return $this->visibleIndex()->title ?? FileLabel::of($this->name);
    }

    public function visibleIndex(): ?DocumentDescriptor {
        return $this->indexDocument?->hidden === false ? $this->indexDocument : null;
    }

    /**
     * Visible documents and sections directly under this node, in reading order.
     *
     * @return list<DocumentDescriptor|self>
     */
    public function entries(): array {
        $entries = [
            ...array_filter($this->documents, fn(DocumentDescriptor $document): bool => ! $document->hidden),
            ...array_filter(array_values($this->children), fn(self $child): bool => $child->hasVisibleContent()),
        ];

        usort($entries, fn(DocumentDescriptor|self $left, DocumentDescriptor|self $right): int => self::compare($left, $right));

        return $entries;
    }

    /**
     * Every visible document below this node, in reading order.
     *
     * @return list<DocumentDescriptor>
     */
    public function visibleDocuments(): array {
        $index = $this->visibleIndex();
        $documents = $index === null ? [] : [$index];

        foreach ($this->entries() as $entry) {
            array_push($documents, ...($entry instanceof self ? $entry->visibleDocuments() : [$entry]));
        }

        return $documents;
    }

    private function hasVisibleContent(): bool {
        if ($this->visibleIndex() !== null) {
            return true;
        }

        foreach ($this->documents as $document) {
            if (! $document->hidden) {
                return true;
            }
        }

        foreach ($this->children as $child) {
            if ($child->hasVisibleContent()) {
                return true;
            }
        }

        return false;
    }

    private static function compare(DocumentDescriptor|self $left, DocumentDescriptor|self $right): int {
        // Natural order: "Step 2" comes before "Step 10".
        return self::weight($left) <=> self::weight($right)
            ?: strnatcasecmp(self::sortableTitle($left), self::sortableTitle($right));
    }

    /**
     * Without accents, or as written in scripts that have no Latin form.
     */
    private static function sortableTitle(DocumentDescriptor|self $entry): string {
        $title = self::titleOf($entry);

        return trim(Str::ascii($title)) ?: $title;
    }

    private static function weight(DocumentDescriptor|self $entry): int {
        $order = $entry instanceof self
            ? $entry->indexDocument->order ?? NumberedName::position($entry->name)
            : $entry->order;

        return $order ?? PHP_INT_MAX;
    }

    private static function titleOf(DocumentDescriptor|self $entry): string {
        return $entry instanceof self ? $entry->label() : $entry->title;
    }
}
