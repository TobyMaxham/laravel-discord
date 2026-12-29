<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Enums;

enum HandlerType
{
    case Command;
    case Button;
    case Select;
    case Event;

    /**
     * The prefix the gateway uses in ack rules.
     */
    public function ackPrefix(): ?string
    {
        return match ($this) {
            self::Command => 'command',
            self::Button, self::Select => 'component',
            self::Event => null,
        };
    }

    public function defaultAckMode(): ?AckMode
    {
        return match ($this) {
            self::Command => AckMode::Defer,
            self::Button, self::Select => AckMode::Update,
            self::Event => null,
        };
    }
}
