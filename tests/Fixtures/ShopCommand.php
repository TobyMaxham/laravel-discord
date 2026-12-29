<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Tests\Fixtures;

use TobyMaxham\Discord\Commands\Option;

class ShopCommand extends Probe
{
    protected string $description = 'Buy and sell';

    public function options(): array
    {
        return [
            Option::subcommand('list', 'Show everything'),
            Option::group('item', 'Handle a single item', [
                Option::subcommand('buy', 'Buy an item', [
                    Option::string('name', 'Which one')->required()->choices(['Fishing rod' => 'rod'])->max(20),
                    Option::integer('amount', 'How many')->min(1)->max(10),
                ]),
            ]),
        ];
    }
}
