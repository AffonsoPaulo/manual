<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

use Closure;
use JsonSerializable;
use ServeraCloud\Manual\Support\FileLabel;
use ServeraCloud\Manual\Support\ManualText;

final readonly class DocumentDescriptor implements JsonSerializable {
    /**
     * @param  list<string>  $directorySegments
     * @param  array<string, mixed>  $frontMatter
     * @param  list<Heading>  $headings
     */
    public function __construct(
        public string $absolutePath,
        public string $relativePath,
        public array $directorySegments,
        public string $basename,
        public string $routePath,
        public ?string $key,
        public bool $isIndex,
        public string $title,
        public ?string $description,
        public bool $hidden,
        public ?int $order,
        public array $frontMatter,
        public array $headings,
        public string $markdown,
        public string $plainText,
        public int $fileMtime,
    ) {
    }

    public function sourceDirectoryPath(): string {
        return implode('/', $this->directorySegments);
    }

    /**
     * @return list<string>
     */
    public function sourcePathSegments(): array {
        if ($this->isIndex) {
            return $this->directorySegments;
        }

        return [...$this->directorySegments, $this->basename];
    }

    public function fallbackLabel(): string {
        if ($this->isIndex && $this->directorySegments !== []) {
            return FileLabel::of($this->directorySegments[count($this->directorySegments) - 1]);
        }

        if ($this->isIndex) {
            return ManualText::get('home_title');
        }

        return FileLabel::of($this->basename);
    }

    public function isHomePage(): bool {
        return $this->routePath === '';
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): self {
        return new self(...[...get_object_vars($this), ...$changes]);
    }

    /**
     * Applies a transformation to every text that may contain generated URLs.
     *
     * @param  Closure(string): string  $transform
     */
    public function mapText(Closure $transform): self {
        $markdown = $transform($this->markdown);

        if ($markdown === $this->markdown) {
            return $this; // The other texts are all derived from the Markdown source.
        }

        return $this->with([
            'title' => $transform($this->title),
            'headings' => array_map(
                fn(Heading $heading): Heading => new Heading($heading->level, $transform($heading->text), $heading->anchor),
                $this->headings,
            ),
            'markdown' => $markdown,
            'plainText' => $transform($this->plainText),
        ]);
    }

    /**
     * Plain array for cache stores, which may refuse to unserialize objects.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array {
        return [
            ...get_object_vars($this),
            'headings' => array_map(fn(Heading $heading): array => $heading->jsonSerialize(), $this->headings),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self {
        $data['headings'] = array_map(fn(array $heading): Heading => new Heading(...$heading), $data['headings']);

        return new self(...$data);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array {
        return [
            'relative_path' => $this->relativePath,
            'route_path' => $this->routePath,
            'key' => $this->key,
            'title' => $this->title,
            'description' => $this->description,
            'hidden' => $this->hidden,
            'order' => $this->order,
            'headings' => $this->headings,
        ];
    }
}
