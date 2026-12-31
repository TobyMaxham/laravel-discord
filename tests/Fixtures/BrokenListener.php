<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Tests\Fixtures;

use RuntimeException;
use TobyMaxham\Discord\Event;

class BrokenListener
{
    public function handle(Event $event): void
    {
        throw new RuntimeException('listener broken');
    }
}
