<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

final readonly class Guild
{
    public function __construct(
        public string $id,
        public ?string $locale = null,
    ) {
    }
}
