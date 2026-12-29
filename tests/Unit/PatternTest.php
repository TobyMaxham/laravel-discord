<?php

declare(strict_types=1);

use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\Bots\Pattern;
use TobyMaxham\Discord\Bots\Registration;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Tests\Fixtures\Probe;

it('matches wildcards', function (string $pattern, string $subject, ?array $expected) {
    expect((new Pattern($pattern))->match($subject))->toBe($expected);
})->with([
    ['fish', 'fish', []],
    ['fish', 'fish:1', null],
    ['fish:*', 'fish:1:2', ['1:2']],
    ['fish:*', 'xfish:1', null],
    ['fish:*:sell', 'fish:1:sell', ['1']],
    ['fish:*:sell', 'fish:1:keep', null],
    ['fish:*:*', 'fish:1:a:b', ['1', 'a:b']],
    ['a.c', 'abc', null],
    ['fish:*', "fish:a\nb", ["a\nb"]],
]);

it('uses the most specific handler', function (string $subject, string $expected) {
    $registry = new HandlerRegistry();

    foreach (['*', 'fish:*', 'fish:big:*', 'fish:big:1'] as $pattern) {
        $registry->add(new Registration(HandlerType::Button, $pattern, Probe::class));
    }

    expect($registry->find('main', HandlerType::Button, $subject)[0]->pattern->value)->toBe($expected);
})->with([
    ['fish:big:1', 'fish:big:1'],
    ['fish:big:2', 'fish:big:*'],
    ['fish:small', 'fish:*'],
    ['other', '*'],
]);
