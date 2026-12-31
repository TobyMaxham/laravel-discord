<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

final readonly class Channel
{
    public function __construct(
        public string $id,
        public ?string $name = null,
        public ?int $type = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['id'], $data['name'] ?? null, $data['type'] ?? null);
    }

    public function mention(): string
    {
        return "<#{$this->id}>";
    }
}
