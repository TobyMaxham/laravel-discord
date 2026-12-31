<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\AssertionFailedError;
use TobyMaxham\Discord\Facades\Discord;
use TobyMaxham\Discord\Interactions\Interaction;
use TobyMaxham\Discord\Replies\Reply;
use TobyMaxham\Discord\Tests\Fixtures\Listener;
use TobyMaxham\Discord\Tests\Fixtures\Probe;
use TobyMaxham\Discord\Tests\Fixtures\ShopCommand;

beforeEach(fn () => Http::fake());
afterEach(fn () => Http::assertNothingSent());

it('runs commands with subcommands and groups', function () {
    Discord::command('shop', ShopCommand::class);
    Probe::$answer = fn (Interaction $i) => Reply::text($i->options->integer('amount').'x '.$i->options->string('name'));

    Discord::fake()->runCommand('shop item buy', ['name' => 'rod', 'amount' => 2])->assertReplied('2x rod');

    expect(Probe::$interaction->subcommandGroup())->toBe('item')
        ->and(Probe::$interaction->subcommand())->toBe('buy');
});

it('presses buttons and selects values', function () {
    Discord::button('fish:*', Probe::class)->select('shop:*', Probe::class);

    $discord = Discord::fake();
    $discord->pressButton('fish:9')->assertReplied(fn (array $message) => $message['content'] === 'done');
    expect(Probe::$interaction->wildcard())->toBe('9');

    $discord->choose('shop:1', ['rod', 'bait']);
    expect(Probe::$interaction->values())->toBe(['rod', 'bait']);
});

it('records messages and requests', function () {
    $discord = Discord::fake();
    $discord->assertNothingSent();

    Discord::client()->sendMessage('1', 'Hello');
    Discord::client('main')->addRole('1', '2', '3');

    $discord->assertMessageSent('1', 'Hello')
        ->assertRequested('PUT', '/guilds/1/members/2/roles/3')
        ->assertNotReplied();
});

it('delivers events', function () {
    Discord::on('GUILD_MEMBER_ADD', Listener::class);

    Discord::fake()->receive('GUILD_MEMBER_ADD', ['user' => ['id' => '1']]);

    expect(Probe::$events[0]->get('user.id'))->toBe('1');
});

it('fails the assertions', function (Closure $assertion) {
    expect(fn () => $assertion(Discord::fake()))->toThrow(AssertionFailedError::class);
})->with([
    'reply' => fn ($discord) => $discord->assertReplied(),
    'message' => fn ($discord) => $discord->assertMessageSent('1'),
    'request' => fn ($discord) => $discord->assertRequested('GET', '/x'),
]);
