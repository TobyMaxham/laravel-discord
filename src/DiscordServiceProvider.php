<?php

declare(strict_types=1);

namespace TobyMaxham\Discord;

use Illuminate\Support\ServiceProvider;
use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\Console\ConnectCommand;
use TobyMaxham\Discord\Console\MakeCommandCommand;
use TobyMaxham\Discord\Console\RegisterCommand;
use TobyMaxham\Discord\Console\StatusCommand;
use TobyMaxham\Discord\Http\DiscordClient;

class DiscordServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/discord.php', 'discord');

        $this->app->singleton(HandlerRegistry::class);
        $this->app->singleton(DiscordManager::class);
        $this->app->bind(DiscordClient::class, fn () => $this->app->make(DiscordManager::class)->client());
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([__DIR__.'/../config/discord.php' => $this->app->configPath('discord.php')], 'discord-config');

        $this->commands([
            ConnectCommand::class,
            RegisterCommand::class,
            StatusCommand::class,
            MakeCommandCommand::class,
        ]);
    }
}
