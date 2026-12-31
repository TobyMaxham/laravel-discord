<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use Illuminate\Contracts\Config\Repository;
use TobyMaxham\Discord\Exceptions\ConfigurationException;

final readonly class BotRepository
{
    public function __construct(private Repository $config)
    {
    }

    /**
     * @return array<string, Bot>
     */
    public function all(): array
    {
        $bots = [];

        foreach ($this->config->get('discord.bots', []) as $name => $config) {
            $bots[(string) $name] = Bot::fromConfig((string) $name, $config);
        }

        return $bots;
    }

    public function has(string $name): bool
    {
        return isset($this->config->get('discord.bots', [])[$name]);
    }

    /**
     * All bots, or just the given one.
     *
     * @return array<string, Bot>
     */
    public function only(?string $name): array
    {
        return $name === null ? $this->all() : [$name => $this->get($name)];
    }

    /**
     * Without a name the first configured bot is used.
     */
    public function get(?string $name = null): Bot
    {
        $bots = $this->all();
        $name ??= (string) array_key_first($bots);

        return $bots[$name] ?? throw ConfigurationException::unknownBot($name);
    }
}
