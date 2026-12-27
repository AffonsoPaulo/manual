<?php

declare(strict_types=1);

namespace ServeraCloud\Manual\Data;

use ServeraCloud\Manual\Exceptions\ManualException;

/**
 * A document left out of the manual because it could not be loaded.
 */
final readonly class DocumentError {
    /**
     * @param  string|null  $routePath  The route the document would have, or null when another document owns it.
     * @param  class-string<ManualException>  $type
     */
    public function __construct(
        public string $relativePath,
        public ?string $routePath,
        public string $type,
        public string $message,
    ) {
    }

    public function toException(): ManualException {
        return new ($this->type)($this->message);
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array {
        return get_object_vars($this);
    }

    /**
     * @param  array{relativePath: string, routePath: string|null, type: class-string<ManualException>, message: string}  $data
     */
    public static function fromArray(array $data): self {
        return new self(...$data);
    }
}
