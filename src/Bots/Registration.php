<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Enums\HandlerType;

final readonly class Registration
{
    public Pattern $pattern;

    /**
     * @param  class-string  $handler
     */
    public function __construct(
        public HandlerType $type,
        string $pattern,
        public string $handler,
        public ?AckMode $ack = null,
        public ?string $bot = null,
    ) {
        $this->pattern = new Pattern($pattern);
    }
}
