<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

use JsonSerializable;

final readonly class Heading implements JsonSerializable {
    public function __construct(
        public int $level,
        public string $text,
        public string $anchor,
    ) {
    }

    /**
     * @return array{level: int, text: string, anchor: string}
     */
    public function jsonSerialize(): array {
        return [
            'level' => $this->level,
            'text' => $this->text,
            'anchor' => $this->anchor,
        ];
    }
}
