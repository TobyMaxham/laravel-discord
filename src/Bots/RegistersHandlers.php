<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use InvalidArgumentException;
use TobyMaxham\Discord\Command;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Enums\HandlerType;

trait RegistersHandlers
{
    abstract protected function register(HandlerType $type, string $pattern, string $handler, ?AckMode $ack = null): void;

    /**
     * @param  class-string<Command>  $handler
     */
    public function command(string $name, string $handler): static
    {
        if (! is_subclass_of($handler, Command::class)) {
            throw new InvalidArgumentException("[{$handler}] must extend ".Command::class.'.');
        }

        $this->register(HandlerType::Command, $name, $handler);

        return $this;
    }

    /**
     * @param  class-string  $handler
     */
    public function button(string $customId, string $handler, AckMode $ack = AckMode::Update): static
    {
        $this->register(HandlerType::Button, $customId, $handler, $ack);

        return $this;
    }

    /**
     * @param  class-string  $handler
     */
    public function select(string $customId, string $handler, AckMode $ack = AckMode::Update): static
    {
        $this->register(HandlerType::Select, $customId, $handler, $ack);

        return $this;
    }

    /**
     * @param  class-string  $handler
     */
    public function on(string $event, string $handler): static
    {
        $this->register(HandlerType::Event, $event, $handler);

        return $this;
    }
}
