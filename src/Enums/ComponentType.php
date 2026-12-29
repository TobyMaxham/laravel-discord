<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Enums;

enum ComponentType: int
{
    case ActionRow = 1;
    case Button = 2;
    case StringSelect = 3;
    case UserSelect = 5;
    case RoleSelect = 6;
    case MentionableSelect = 7;
    case ChannelSelect = 8;
}
