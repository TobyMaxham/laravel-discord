<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Tests\Fixtures;

use TobyMaxham\Discord\Event;

class Listener
{
    public function handle(Event $event): void
    {
        Probe::$events[] = $event;
    }
}
