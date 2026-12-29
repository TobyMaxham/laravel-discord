<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Replies;

use TobyMaxham\Discord\Enums\ComponentType;

final class Reply
{
    public const int EPHEMERAL = 64;

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(private array $data = [])
    {
    }

    public static function make(): self
    {
        return new self();
    }

    public static function text(string $content): self
    {
        return new self(['content' => $content]);
    }

    /**
     * Anything Discord accepts as a message. Pings stay off unless allowed_mentions is given.
     *
     * @param  array<string, mixed>  $data
     */
    public static function raw(array $data): self
    {
        return new self($data);
    }

    public function embed(Embed ...$embeds): self
    {
        foreach ($embeds as $embed) {
            $this->data['embeds'][] = $embed->toArray();
        }

        return $this;
    }

    public function buttons(Button ...$buttons): self
    {
        foreach (array_chunk($buttons, 5) as $row) {
            $this->row(array_map(fn (Button $button) => $button->toArray(), $row));
        }

        return $this;
    }

    public function select(SelectMenu $menu): self
    {
        return $this->row([$menu->toArray()]);
    }

    /**
     * Removes the buttons and menus of the message that is updated.
     */
    public function withoutComponents(): self
    {
        $this->data['components'] = [];

        return $this;
    }

    /**
     * Only has an effect with AckMode::None. In all other cases the gateway has already decided.
     */
    public function ephemeral(): self
    {
        $this->data['flags'] = ($this->data['flags'] ?? 0) | self::EPHEMERAL;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $mentions  e.g. ['users' => ['100000000000000001']]
     */
    public function allowMentions(array $mentions): self
    {
        $this->data['allowed_mentions'] = $mentions;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data + ['allowed_mentions' => ['parse' => []]];
    }

    /**
     * @param  list<array<string, mixed>>  $components
     */
    private function row(array $components): self
    {
        $this->data['components'][] = ['type' => ComponentType::ActionRow->value, 'components' => $components];

        return $this;
    }
}
