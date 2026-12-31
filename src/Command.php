<?php

declare(strict_types=1);

namespace TobyMaxham\Discord;

use TobyMaxham\Discord\Commands\Option;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Interactions\Interaction;
use TobyMaxham\Discord\Replies\Reply;

abstract class Command
{
    protected string $description = '';

    protected bool $ephemeral = false;

    abstract public function handle(Interaction $interaction): Reply;

    public function description(): string
    {
        return $this->description;
    }

    /**
     * Options, or subcommands and groups. Discord does not allow mixing both.
     *
     * @return list<Option>
     */
    public function options(): array
    {
        return [];
    }

    public function isEphemeral(): bool
    {
        return $this->ephemeral;
    }

    public function ackMode(): AckMode
    {
        return $this->isEphemeral() ? AckMode::DeferEphemeral : AckMode::Defer;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(string $name): array
    {
        return [
            'type' => 1,
            'name' => $name,
            'description' => $this->description(),
            'options' => array_map(fn (Option $option) => $option->toArray(), $this->options()),
        ];
    }
}
