<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Commands;

use TobyMaxham\Discord\Enums\OptionType;

final class Option
{
    /** @var array<string, mixed> */
    private array $attributes = [];

    public function __construct(
        private readonly OptionType $type,
        private readonly string $name,
        private readonly string $description,
    ) {
    }

    public static function string(string $name, string $description): self
    {
        return new self(OptionType::String, $name, $description);
    }

    public static function integer(string $name, string $description): self
    {
        return new self(OptionType::Integer, $name, $description);
    }

    public static function number(string $name, string $description): self
    {
        return new self(OptionType::Number, $name, $description);
    }

    public static function boolean(string $name, string $description): self
    {
        return new self(OptionType::Boolean, $name, $description);
    }

    public static function user(string $name, string $description): self
    {
        return new self(OptionType::User, $name, $description);
    }

    public static function channel(string $name, string $description): self
    {
        return new self(OptionType::Channel, $name, $description);
    }

    public static function role(string $name, string $description): self
    {
        return new self(OptionType::Role, $name, $description);
    }

    public static function mentionable(string $name, string $description): self
    {
        return new self(OptionType::Mentionable, $name, $description);
    }

    public static function attachment(string $name, string $description): self
    {
        return new self(OptionType::Attachment, $name, $description);
    }

    /**
     * @param  list<self>  $options
     */
    public static function subcommand(string $name, string $description, array $options = []): self
    {
        return (new self(OptionType::Subcommand, $name, $description))->set('options', $options);
    }

    /**
     * @param  list<self>  $subcommands
     */
    public static function group(string $name, string $description, array $subcommands): self
    {
        return (new self(OptionType::SubcommandGroup, $name, $description))->set('options', $subcommands);
    }

    public function required(bool $required = true): self
    {
        return $this->set('required', $required);
    }

    /**
     * @param  array<string, string|int|float>  $choices  label => value
     */
    public function choices(array $choices): self
    {
        return $this->set('choices', array_map(
            fn (string|int $label, string|int|float $value) => ['name' => (string) $label, 'value' => $value],
            array_keys($choices),
            $choices,
        ));
    }

    /**
     * Smallest number, or shortest length for strings.
     */
    public function min(int|float $min): self
    {
        return $this->set($this->type === OptionType::String ? 'min_length' : 'min_value', $min);
    }

    /**
     * Largest number, or longest length for strings.
     */
    public function max(int|float $max): self
    {
        return $this->set($this->type === OptionType::String ? 'max_length' : 'max_value', $max);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $attributes = $this->attributes;

        if (isset($attributes['options'])) {
            $attributes['options'] = array_map(fn (self $option) => $option->toArray(), $attributes['options']);
        }

        return [
            'type' => $this->type->value,
            'name' => $this->name,
            'description' => $this->description,
            ...$attributes,
        ];
    }

    private function set(string $key, mixed $value): self
    {
        $this->attributes[$key] = $value;

        return $this;
    }
}
