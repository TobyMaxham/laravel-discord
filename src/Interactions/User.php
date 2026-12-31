<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

final readonly class User
{
    public function __construct(
        public string $id,
        public string $username,
        public ?string $globalName = null,
        public ?string $avatar = null,
        public bool $bot = false,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            $data['username'] ?? '',
            $data['global_name'] ?? null,
            $data['avatar'] ?? null,
            $data['bot'] ?? false,
        );
    }

    public function displayName(): string
    {
        return $this->globalName ?? $this->username;
    }

    public function mention(): string
    {
        return "<@{$this->id}>";
    }
}
