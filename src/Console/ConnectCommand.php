<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use TobyMaxham\Discord\Bots\Bot;
use TobyMaxham\Discord\Bots\BotRepository;
use TobyMaxham\Discord\Bots\GatewaySettings;
use TobyMaxham\Discord\Exceptions\ConfigurationException;
use TobyMaxham\Discord\Exceptions\DiscordException;
use TobyMaxham\Discord\Http\GatewayClient;

final class ConnectCommand extends Command
{
    protected $signature = 'discord:connect {bot? : Only connect this bot}';

    protected $description = 'Register the configured bots at the gateway';

    public function handle(BotRepository $bots, GatewaySettings $settings, GatewayClient $gateway, Repository $config): int
    {
        $exitCode = self::SUCCESS;

        try {
            /** @var string|null $name */
            $name = $this->argument('bot');
            $selected = $bots->only($name);
            $webhookUrl = $this->webhookUrl($config);
        } catch (DiscordException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($selected as $bot) {
            try {
                $status = $gateway->putBot($bot->name, $this->payload($bot, $settings, $webhookUrl));
                $this->components->info("[{$bot->name}] is registered, state: ".($status['state'] ?? 'unknown').'.');
            } catch (DiscordException $e) {
                $this->components->error("[{$bot->name}] {$e->getMessage()}");
                $exitCode = self::FAILURE;
            }
        }

        return $exitCode;
    }

    private function webhookUrl(Repository $config): string
    {
        // Without the secret every event would be rejected later on.
        if (blank($config->get('discord.webhook.secret'))) {
            throw ConfigurationException::missing('discord.webhook.secret', 'DISCORD_WEBHOOK_SECRET');
        }

        return $config->get('discord.webhook.url')
            ?: throw ConfigurationException::missing('discord.webhook.url', 'DISCORD_WEBHOOK_URL');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Bot $bot, GatewaySettings $settings, string $webhookUrl): array
    {
        return [
            'token' => $bot->token(),
            'webhook_url' => $webhookUrl,
            'enabled' => true,
            'intents' => $bot->intents,
            'events' => $settings->events($bot->name),
            'presence' => $bot->presence,
            'ack' => $settings->ackRules($bot->name),
        ];
    }
}
