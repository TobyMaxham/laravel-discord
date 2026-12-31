<?php

declare(strict_types=1);

use TobyMaxham\Discord\Interactions\Options;

function typedOptions(): array
{
    return [
        ['name' => 'text', 'type' => 3, 'value' => 'hi'],
        ['name' => 'count', 'type' => 4, 'value' => 5],
        ['name' => 'public', 'type' => 5, 'value' => false],
        ['name' => 'who', 'type' => 6, 'value' => '500000000000000002'],
        ['name' => 'where', 'type' => 7, 'value' => '400000000000000002'],
        ['name' => 'role', 'type' => 8, 'value' => '600000000000000002'],
        ['name' => 'price', 'type' => 10, 'value' => 3],
        ['name' => 'file', 'type' => 11, 'value' => '800000000000000001'],
    ];
}

it('reads typed options', function (array $options, ?string $group, ?string $subcommand) {
    $options = Options::fromArray(['options' => $options, 'resolved' => [
        'users' => ['500000000000000002' => ['id' => '500000000000000002', 'username' => 'other']],
        'channels' => ['400000000000000002' => ['id' => '400000000000000002', 'name' => 'random', 'type' => 0]],
        'roles' => ['600000000000000002' => ['id' => '600000000000000002', 'name' => 'Angler']],
        'attachments' => ['800000000000000001' => ['id' => '800000000000000001', 'filename' => 'a.png']],
    ]]);

    expect($options->group)->toBe($group)
        ->and($options->subcommand)->toBe($subcommand)
        ->and($options->string('text'))->toBe('hi')
        ->and($options->integer('count'))->toBe(5)
        ->and($options->boolean('public', true))->toBeFalse()
        ->and($options->number('price'))->toBe(3.0)
        ->and($options->user('who')->id)->toBe('500000000000000002')
        ->and($options->channel('where')->name)->toBe('random')
        ->and($options->role('role')->name)->toBe('Angler')
        ->and($options->attachment('file')['filename'])->toBe('a.png')
        ->and($options->integer('missing', 1))->toBe(1)
        ->and($options->user('missing'))->toBeNull();
})->with([
    'command' => [fn () => typedOptions(), null, null],
    'subcommand' => [fn () => [['name' => 'buy', 'type' => 1, 'options' => typedOptions()]], null, 'buy'],
    'group' => [
        fn () => [['name' => 'item', 'type' => 2, 'options' => [['name' => 'buy', 'type' => 1, 'options' => typedOptions()]]]],
        'item',
        'buy',
    ],
]);
