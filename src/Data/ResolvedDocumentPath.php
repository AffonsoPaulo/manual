<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

use ServeraCloud\Manual\Support\FileLabel;
use ServeraCloud\Manual\Support\ManualText;

final readonly class ResolvedDocumentPath {
    /**
     * @param  list<string>  $directorySegments
     */
    public function __construct(
        public string $absolutePath,
        public string $relativePath,
        public array $directorySegments,
        public string $basename,
        public bool $isIndex,
    ) {
    }

    public function directoryPath(): string {
        return dirname($this->absolutePath);
    }

    public function suggestedTitle(): string {
        if ($this->isIndex && $this->directorySegments !== []) {
            $segments = $this->directorySegments;

            return FileLabel::of((string) end($segments));
        }

        if ($this->isIndex) {
            return ManualText::get('home_title');
        }

        return FileLabel::of($this->basename);
    }
}
