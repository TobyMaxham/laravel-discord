<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Enums;

enum InteractionType: int
{
    case Ping = 1;
    case Command = 2;
    case Component = 3;
    case Autocomplete = 4;
    case Modal = 5;

    public function defaultAckMode(): AckMode
    {
        return match ($this) {
            self::Command, self::Modal => AckMode::Defer,
            self::Component => AckMode::Update,
            self::Ping, self::Autocomplete => AckMode::None,
        };
    }
}
