<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Exceptions;

class ConfigurationException extends DiscordException
{
    public static function missing(string $key, ?string $env = null): self
    {
        return new self("Missing config value [{$key}].".($env ? " Set {$env} in your .env file." : ''));
    }

    public static function unknownBot(string $name): self
    {
        return new self("Discord bot [{$name}] is not configured in config/discord.php.");
    }
}
