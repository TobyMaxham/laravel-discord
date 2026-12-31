<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use SensitiveParameter;
use TobyMaxham\Discord\Exceptions\ConfigurationException;

final readonly class Bot
{
    /**
     * @param  list<string>  $intents
     * @param  array<string, mixed>  $presence
     */
    public function __construct(
        public string $name,
        #[SensitiveParameter]
        private ?string $token,
        public array $intents,
        public array $presence,
    ) {
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(string $name, #[SensitiveParameter] array $config): self
    {
        $intents = $config['intents'] ?? 'GUILDS';

        if (is_string($intents)) {
            $intents = explode(',', $intents);
        }

        $presence = ['status' => $config['presence']['status'] ?? 'online'];

        if (filled($config['presence']['activity']['name'] ?? null)) {
            $presence['activity'] = array_filter($config['presence']['activity'], filled(...));
        }

        return new self(
            $name,
            $config['token'] ?? null,
            array_values(array_filter(array_map(trim(...), $intents))),
            $presence,
        );
    }

    public function token(): string
    {
        if (blank($this->token)) {
            throw ConfigurationException::missing("discord.bots.{$this->name}.token", $this->name === 'main' ? 'DISCORD_BOT_TOKEN' : null);
        }

        return $this->token;
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['name' => $this->name, 'intents' => $this->intents, 'presence' => $this->presence];
    }
}
