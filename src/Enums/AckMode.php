<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Enums;

enum AckMode: string
{
    case Defer = 'defer';
    case DeferEphemeral = 'defer_ephemeral';
    case Update = 'update';
    case None = 'none';
}
