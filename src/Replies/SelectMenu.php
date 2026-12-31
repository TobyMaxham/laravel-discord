<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Replies;

use TobyMaxham\Discord\Enums\ComponentType;

final class SelectMenu
{
    /** @var array<string, mixed> */
    private array $data;

    private function __construct(ComponentType $type, string $customId)
    {
        $this->data = ['type' => $type->value, 'custom_id' => $customId];
    }

    public static function make(string $customId): self
    {
        return new self(ComponentType::StringSelect, $customId);
    }

    public static function users(string $customId): self
    {
        return new self(ComponentType::UserSelect, $customId);
    }

    public static function roles(string $customId): self
    {
        return new self(ComponentType::RoleSelect, $customId);
    }

    public static function channels(string $customId): self
    {
        return new self(ComponentType::ChannelSelect, $customId);
    }

    public static function mentionables(string $customId): self
    {
        return new self(ComponentType::MentionableSelect, $customId);
    }

    public function option(string $label, string $value, ?string $description = null, bool $default = false): self
    {
        $this->data['options'][] = array_filter([
            'label' => $label,
            'value' => $value,
            'description' => $description,
            'default' => $default,
        ], fn (mixed $attribute) => $attribute !== null && $attribute !== false);

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->data['placeholder'] = $placeholder;

        return $this;
    }

    /**
     * How many values can be picked.
     */
    public function between(int $min, int $max): self
    {
        $this->data['min_values'] = $min;
        $this->data['max_values'] = $max;

        return $this;
    }

    public function disabled(bool $disabled = true): self
    {
        $this->data['disabled'] = $disabled;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
