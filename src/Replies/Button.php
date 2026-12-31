<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Replies;

use TobyMaxham\Discord\Enums\ButtonStyle;
use TobyMaxham\Discord\Enums\ComponentType;

final class Button
{
    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(private array $data)
    {
    }

    public static function make(string $label, string $customId, ButtonStyle $style = ButtonStyle::Secondary): self
    {
        return new self(['style' => $style->value, 'label' => $label, 'custom_id' => $customId]);
    }

    public static function primary(string $label, string $customId): self
    {
        return self::make($label, $customId, ButtonStyle::Primary);
    }

    public static function success(string $label, string $customId): self
    {
        return self::make($label, $customId, ButtonStyle::Success);
    }

    public static function danger(string $label, string $customId): self
    {
        return self::make($label, $customId, ButtonStyle::Danger);
    }

    public static function link(string $label, string $url): self
    {
        return new self(['style' => ButtonStyle::Link->value, 'label' => $label, 'url' => $url]);
    }

    /**
     * A unicode emoji, or name and ID of a custom one.
     */
    public function emoji(string $name, ?string $id = null): self
    {
        $this->data['emoji'] = array_filter(['name' => $name, 'id' => $id]);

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
        return ['type' => ComponentType::Button->value, ...$this->data];
    }
}
