<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Facades;

use Illuminate\Support\Facades\Facade;
use TobyMaxham\Discord\DiscordManager;
use TobyMaxham\Discord\Testing\DiscordFake;

/**
 * @method static \Illuminate\Routing\Route webhook(string $path)
 * @method static \TobyMaxham\Discord\DiscordManager command(string $name, string $handler)
 * @method static \TobyMaxham\Discord\DiscordManager button(string $customId, string $handler, \TobyMaxham\Discord\Enums\AckMode $ack = \TobyMaxham\Discord\Enums\AckMode::Update)
 * @method static \TobyMaxham\Discord\DiscordManager select(string $customId, string $handler, \TobyMaxham\Discord\Enums\AckMode $ack = \TobyMaxham\Discord\Enums\AckMode::Update)
 * @method static \TobyMaxham\Discord\DiscordManager on(string $event, string $handler)
 * @method static \TobyMaxham\Discord\Bots\BotRegistrar bot(string $name)
 * @method static \TobyMaxham\Discord\Http\DiscordClient client(string|null $bot = null)
 *
 * @see DiscordManager
 */
class Discord extends Facade
{
    public static function fake(): DiscordFake
    {
        $fake = app(DiscordFake::class);
        static::swap($fake);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return DiscordManager::class;
    }
}
