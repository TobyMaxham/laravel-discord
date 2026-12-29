<?php

declare(strict_types=1);

use TobyMaxham\Discord\Replies\Button;
use TobyMaxham\Discord\Replies\Embed;
use TobyMaxham\Discord\Replies\Reply;
use TobyMaxham\Discord\Replies\SelectMenu;

it('builds a message', function () {
    $reply = Reply::text('Shop')
        ->embed(Embed::make('Rod')->color('#5865F2')->field('Price', '10', inline: true))
        ->buttons(Button::primary('Buy', 'buy:1')->emoji('🎣'), Button::link('Help', 'https://example.com')->disabled())
        ->select(SelectMenu::make('shop:1')->placeholder('Pick one')->option('Rod', 'rod', default: true)->between(1, 2));

    expect($reply->toArray())->toBe([
        'content' => 'Shop',
        'embeds' => [['title' => 'Rod', 'color' => 0x5865F2, 'fields' => [['name' => 'Price', 'value' => '10', 'inline' => true]]]],
        'components' => [
            ['type' => 1, 'components' => [
                ['type' => 2, 'style' => 1, 'label' => 'Buy', 'custom_id' => 'buy:1', 'emoji' => ['name' => '🎣']],
                ['type' => 2, 'style' => 5, 'label' => 'Help', 'url' => 'https://example.com', 'disabled' => true],
            ]],
            ['type' => 1, 'components' => [[
                'type' => 3, 'custom_id' => 'shop:1', 'placeholder' => 'Pick one',
                'options' => [['label' => 'Rod', 'value' => 'rod', 'default' => true]],
                'min_values' => 1, 'max_values' => 2,
            ]]],
        ],
        'allowed_mentions' => ['parse' => []],
    ]);
});

it('puts five buttons in a row', function () {
    $buttons = array_map(fn (int $i) => Button::make("Button {$i}", "b:{$i}"), range(1, 6));

    expect(array_map(fn (array $row) => count($row['components']), Reply::make()->buttons(...$buttons)->toArray()['components']))
        ->toBe([5, 1]);
});

it('can remove the components', function () {
    expect(Reply::text('Sold')->withoutComponents()->toArray()['components'])->toBe([]);
});
