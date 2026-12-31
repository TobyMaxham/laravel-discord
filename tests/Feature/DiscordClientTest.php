<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use TobyMaxham\Discord\Exceptions\ConfigurationException;
use TobyMaxham\Discord\Exceptions\RequestException;
use TobyMaxham\Discord\Facades\Discord;
use TobyMaxham\Discord\Http\DiscordApi;
use TobyMaxham\Discord\Http\DiscordClient;
use TobyMaxham\Discord\Replies\Reply;

it('sends messages with a nonce and without pings', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '700000000000000001'])]);

    $message = Discord::client()->sendMessage('400000000000000001', 'Hello');

    expect($message['id'])->toBe('700000000000000001');
    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request->url() === 'https://discord.com/api/v10/channels/400000000000000001/messages'
        && $request->hasHeader('Authorization', 'Bot bot-token')
        && $request['content'] === 'Hello'
        && $request['allowed_mentions'] === ['parse' => []]
        && $request['enforce_nonce'] === true
        && strlen($request['nonce']) === 25);
});

it('offers the other calls', function (Closure $call, string $method, string $path) {
    Http::fake(['discord.com/*' => Http::response(status: 204)]);

    $call(app(DiscordClient::class));

    Http::assertSent(fn ($request) => $request->method() === $method
        && $request->url() === 'https://discord.com/api/v10'.$path);
})->with([
    'edit' => [fn ($c) => $c->editMessage('1', '2', Reply::text('x')), 'PATCH', '/channels/1/messages/2'],
    'delete' => [fn ($c) => $c->deleteMessage('1', '2'), 'DELETE', '/channels/1/messages/2'],
    'add role' => [fn ($c) => $c->addRole('1', '2', '3'), 'PUT', '/guilds/1/members/2/roles/3'],
    'remove role' => [fn ($c) => $c->removeRole('1', '2', '3'), 'DELETE', '/guilds/1/members/2/roles/3'],
    'request' => [fn ($c) => $c->request('get', 'users/@me', ['a' => 'b']), 'GET', '/users/@me?a=b'],
]);

it('waits as long as discord asks for', function () {
    Http::fakeSequence('discord.com/*')
        ->push(['retry_after' => 1.5], 429, ['Retry-After' => '2'])
        ->push('', 429, ['Retry-After' => '3'])
        ->push(['id' => '1']);

    Discord::client()->sendMessage('1', 'Hello');

    Sleep::assertSequence([Sleep::for(1500)->milliseconds(), Sleep::for(3000)->milliseconds()]);
});

it('gives up if the wait is too long', function () {
    Http::fake(['discord.com/*' => Http::response(['retry_after' => 600], 429)]);

    expect(fn () => Discord::client()->sendMessage('1', 'Hello'))->toThrow(RequestException::class);

    Http::assertSentCount(1);
    Sleep::assertNeverSlept();
});

it('retries server errors with the same nonce', function () {
    Http::fakeSequence('discord.com/*')->push('', 500)->push('', 503)->push(['id' => '1']);

    Discord::client()->sendMessage('1', 'Hello');

    expect(Http::recorded()->map(fn ($pair) => $pair[0]['nonce'])->unique())->toHaveCount(1);
    Http::assertSentCount(3);
});

it('does not retry client errors', function () {
    Http::fake(['discord.com/*' => Http::response(['code' => 50013, 'message' => 'Missing Permissions'], 403)]);

    expect(fn () => Discord::client()->sendMessage('1', 'Hello'))
        ->toThrow(RequestException::class, 'Discord answered POST /channels/1/messages with 403 (50013): Missing Permissions');

    Http::assertSentCount(1);
});

it('keeps tokens out of exceptions', function (Closure $response) {
    Http::fake(['discord.com/*' => $response]);

    try {
        app(DiscordApi::class)->request('PATCH', '/webhooks/1/interaction-token/messages/@original');
    } catch (RequestException $e) {
        expect((string) $e)->not->toContain('interaction-token')
            ->and($e->getMessage())->toContain('/webhooks/1/***/messages/@original')
            ->and($e->getPrevious())->toBeNull();

        return;
    }

    $this->fail('No exception was thrown.');
})->with([
    'connection' => fn ($request) => throw new ConnectionException('cURL error for '.$request->url()),
    'not found' => fn () => Http::response(['message' => 'Unknown Webhook'], 404),
]);

it('retries connection errors', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        return ++$attempts < 3 ? throw new ConnectionException('down') : Http::response(['id' => '1']);
    });

    Discord::client()->sendMessage('1', 'Hello');

    expect($attempts)->toBe(3);
});

it('complains about a missing token', function () {
    config(['discord.bots.main.token' => null]);

    Discord::client();
})->throws(ConfigurationException::class, 'DISCORD_BOT_TOKEN');

it('complains about an unknown bot', function () {
    Discord::bot('other');
})->throws(ConfigurationException::class, '[other]');
