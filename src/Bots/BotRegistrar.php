<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Enums\HandlerType;

final class BotRegistrar
{
    use RegistersHandlers;

    public function __construct(
        private readonly HandlerRegistry $registry,
        private readonly string $bot,
    ) {
    }

    /**
     * @param  class-string  $handler
     */
    protected function register(HandlerType $type, string $pattern, string $handler, ?AckMode $ack = null): void
    {
        $this->registry->add(new Registration($type, $pattern, $handler, $ack, $this->bot));
    }
}
