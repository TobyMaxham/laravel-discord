<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Console;

use Illuminate\Console\Command as ConsoleCommand;
use Illuminate\Contracts\Container\Container;
use TobyMaxham\Discord\Bots\Bot;
use TobyMaxham\Discord\Bots\BotRepository;
use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\Bots\Registration;
use TobyMaxham\Discord\DiscordManager;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Exceptions\DiscordException;

final class RegisterCommand extends ConsoleCommand
{
    protected $signature = 'discord:register
        {bot? : Only register the commands of this bot}
        {--guild= : Register for a single server, changes are visible immediately}';

    protected $description = 'Register the slash commands at Discord';

    public function handle(BotRepository $bots, HandlerRegistry $registry, DiscordManager $discord, Container $container): int
    {
        $exitCode = self::SUCCESS;

        try {
            /** @var string|null $name */
            $name = $this->argument('bot');
            $selected = $bots->only($name);
        } catch (DiscordException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($selected as $bot) {
            $commands = array_map(
                fn (Registration $r) => $container->make($r->handler)->toArray($r->pattern->value),
                $registry->for($bot->name, HandlerType::Command),
            );

            // The PUT replaces everything, so an empty list would delete all existing commands.
            if ($commands === []) {
                $this->components->warn("[{$bot->name}] has no commands, nothing changed.");

                continue;
            }

            try {
                $this->register($bot, $discord, $commands);
                $this->components->info("[{$bot->name}] ".count($commands).' command(s) registered.');
            } catch (DiscordException $e) {
                $this->components->error("[{$bot->name}] {$e->getMessage()}");
                $exitCode = self::FAILURE;
            }
        }

        return $exitCode;
    }

    /**
     * @param  list<array<string, mixed>>  $commands
     */
    private function register(Bot $bot, DiscordManager $discord, array $commands): void
    {
        $client = $discord->client($bot->name);
        $application = $client->request('GET', '/applications/@me')['id'];

        /** @var string|null $guild */
        $guild = $this->option('guild');

        $client->request('PUT', "/applications/{$application}".($guild ? "/guilds/{$guild}" : '').'/commands', $commands);
    }
}
