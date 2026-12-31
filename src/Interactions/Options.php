<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

use TobyMaxham\Discord\Enums\OptionType;

final readonly class Options
{
    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $resolved
     */
    private function __construct(
        private array $values,
        private array $resolved,
        public ?string $subcommand,
        public ?string $group,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  the "data" part of an interaction
     */
    public static function fromArray(array $data): self
    {
        $options = $data['options'] ?? [];
        $subcommand = $group = null;

        if (($options[0]['type'] ?? null) === OptionType::SubcommandGroup->value) {
            $group = $options[0]['name'];
            $options = $options[0]['options'] ?? [];
        }

        if (($options[0]['type'] ?? null) === OptionType::Subcommand->value) {
            $subcommand = $options[0]['name'];
            $options = $options[0]['options'] ?? [];
        }

        return new self(array_column($options, 'value', 'name'), $data['resolved'] ?? [], $subcommand, $group);
    }

    public function has(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->values[$name] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values;
    }

    /**
     * @return ($default is null ? string|null : string)
     */
    public function string(string $name, ?string $default = null): ?string
    {
        return $this->has($name) ? (string) $this->values[$name] : $default;
    }

    /**
     * @return ($default is null ? int|null : int)
     */
    public function integer(string $name, ?int $default = null): ?int
    {
        return $this->has($name) ? (int) $this->values[$name] : $default;
    }

    /**
     * @return ($default is null ? float|null : float)
     */
    public function number(string $name, ?float $default = null): ?float
    {
        return $this->has($name) ? (float) $this->values[$name] : $default;
    }

    public function boolean(string $name, bool $default = false): bool
    {
        return $this->has($name) ? (bool) $this->values[$name] : $default;
    }

    public function user(string $name): ?User
    {
        $user = $this->resolve('users', $name);

        return $user ? User::fromArray($user) : null;
    }

    public function channel(string $name): ?Channel
    {
        $channel = $this->resolve('channels', $name);

        return $channel ? Channel::fromArray($channel) : null;
    }

    public function role(string $name): ?Role
    {
        $role = $this->resolve('roles', $name);

        return $role ? Role::fromArray($role) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function attachment(string $name): ?array
    {
        return $this->resolve('attachments', $name);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolve(string $type, string $name): ?array
    {
        return $this->resolved[$type][$this->string($name, '')] ?? null;
    }
}
