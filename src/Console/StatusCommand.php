<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Console;

use Illuminate\Console\Command;
use TobyMaxham\Discord\Bots\BotRepository;
use TobyMaxham\Discord\Exceptions\DiscordException;
use TobyMaxham\Discord\Http\GatewayClient;

final class StatusCommand extends Command
{
    protected $signature = 'discord:status';

    protected $description = 'Show the state of the bots and their pending events';

    public function handle(GatewayClient $gateway, BotRepository $bots): int
    {
        try {
            $registered = $gateway->bots();
        } catch (DiscordException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $rows = array_map(fn (array $bot) => [
            $bot['key'],
            $bot['state'].(filled($bot['state_reason'] ?? null) ? " ({$bot['state_reason']})" : ''),
            $bot['state_since'] ?? '-',
            $bot['pending_events'] ?? '-',
        ], $registered);

        foreach (array_diff(array_keys($bots->all()), array_column($registered, 'key')) as $name) {
            $rows[] = [$name, 'not registered, run discord:connect', '-', '-'];
        }

        $this->table(['Bot', 'State', 'Since', 'Pending events'], $rows);

        return self::SUCCESS;
    }
}
