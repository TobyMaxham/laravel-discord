<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Tests\Fixtures;

use Closure;
use TobyMaxham\Discord\Command;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Interactions\Interaction;
use TobyMaxham\Discord\Replies\Reply;

/**
 * Remembers what the handler was called with and answers with whatever the test wants.
 */
class Probe extends Command
{
    protected string $description = 'A test command';

    public static ?Interaction $interaction = null;

    public static ?Closure $answer = null;

    /** @var list<string> */
    public static array $calls = [];

    /** @var list<Event> */
    public static array $events = [];

    public static function reset(): void
    {
        self::$interaction = self::$answer = null;
        self::$calls = self::$events = [];
    }

    public function handle(Interaction $interaction): Reply
    {
        self::$interaction = $interaction;
        self::$calls[] = static::class;

        return self::$answer ? (self::$answer)($interaction) : Reply::text('done');
    }
}
