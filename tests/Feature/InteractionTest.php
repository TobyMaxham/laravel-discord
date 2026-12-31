<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Exceptions\HandlerNotFoundException;
use TobyMaxham\Discord\Exceptions\RequestException;
use TobyMaxham\Discord\Facades\Discord;
use TobyMaxham\Discord\Jobs\ProcessDiscordEvent;
use TobyMaxham\Discord\Replies\Reply;
use TobyMaxham\Discord\Tests\Fixtures\BrokenListener;
use TobyMaxham\Discord\Tests\Fixtures\Listener;
use TobyMaxham\Discord\Tests\Fixtures\Probe;
use TobyMaxham\Discord\Tests\Fixtures\SecretProbe;

const WEBHOOK_URL = 'https://discord.com/api/v10/webhooks/100000000000000001/interaction-token';
const CALLBACK_URL = 'https://discord.com/api/v10/interactions/200000000000000001/interaction-token/callback';

beforeEach(function () {
    Discord::command('daily', Probe::class);
    Discord::button('fish:*', Probe::class);
});

it('edits the original message if the interaction was acknowledged', function (array $payload) {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);

    $this->webhook($payload)->assertStatus(202);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->method() === 'PATCH'
        && $request->url() === WEBHOOK_URL.'/messages/@original'
        && ! $request->hasHeader('Authorization')
        && $request->data() === ['content' => 'done', 'allowed_mentions' => ['parse' => []]]);
})->with([
    'defer' => fn () => commandPayload('defer'),
    'defer_ephemeral' => fn () => commandPayload('defer_ephemeral'),
    'update' => fn () => buttonPayload('fish:1'),
]);

it('answers with a callback for ack mode none', function () {
    Http::fake(['discord.com/*' => Http::response(status: 204)]);

    $this->webhook(buttonPayload('fish:1', 'none'))->assertStatus(202);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request->url() === CALLBACK_URL
        && $request['type'] === 4
        && $request['data']['content'] === 'done');
});

it('sends the ephemeral flag only with the callback', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);
    Discord::command('secret', SecretProbe::class);

    $this->webhook(commandPayload('none', ['name' => 'secret']));
    Http::assertSent(fn ($request) => ($request['data']['flags'] ?? null) === 64);

    $this->webhook(['id' => 'event-2'] + commandPayload('defer_ephemeral', ['name' => 'secret']));
    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && ! isset($request['flags']));
});

it('keeps other flags when editing the original message', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);
    Probe::$answer = fn () => Reply::raw(['content' => 'done', 'flags' => 4])->ephemeral();

    $this->webhook(commandPayload());

    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && $request['flags'] === 4);
});

it('treats an already acknowledged callback as success', function () {
    Exceptions::fake();
    Http::fakeSequence('discord.com/*')->push(status: 502)->push(['code' => 40060, 'message' => 'Already acknowledged'], 400);

    $this->webhook(buttonPayload('fish:1', 'none'));

    Exceptions::assertNothingReported();
    Http::assertSentCount(2);
});

it('only logs if the gateway could not acknowledge', function () {
    Http::fake();
    Log::spy();

    $this->webhook(commandPayload(ok: false))->assertStatus(202);

    expect(Probe::$calls)->toBe([]);
    Http::assertNothingSent();
    Log::shouldHaveReceived('warning')->once()
        ->withArgs(fn ($message, $context) => ! str_contains(json_encode($context), 'interaction-token'));
});

it('tells the user if the handler fails', function (array $payload, string $method, string $url, ?int $flags) {
    Exceptions::fake();
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);
    Probe::$answer = fn () => throw new RuntimeException('broken');

    $this->webhook($payload)->assertStatus(202);

    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'broken');
    Http::assertSentCount(1);
    Http::assertSent(function ($request) use ($method, $url, $flags) {
        $message = $request['data'] ?? $request->data();

        return $request->method() === $method && $request->url() === $url
            && $message['content'] === 'Oops.' && ($message['flags'] ?? null) === $flags;
    });
})->with([
    'defer' => [fn () => commandPayload(), 'PATCH', WEBHOOK_URL.'/messages/@original', null],
    'update' => [fn () => buttonPayload('fish:1'), 'POST', WEBHOOK_URL, 64],
    'none' => [fn () => buttonPayload('fish:1', 'none'), 'POST', CALLBACK_URL, 64],
]);

it('tells the user if discord rejects the reply', function () {
    Exceptions::fake();
    Http::fakeSequence('discord.com/*')->push(['code' => 50035, 'message' => 'Invalid Form Body'], 400)->push(['id' => '1']);

    $this->webhook(commandPayload());

    Exceptions::assertReported(fn (RequestException $e) => $e->discordCode === 50035);
    Http::assertSent(fn ($request) => $request['content'] === 'Oops.');
});

it('reports a missing handler', function () {
    Exceptions::fake();
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);

    $this->webhook(commandPayload(data: ['name' => 'unknown']));

    Exceptions::assertReported(HandlerNotFoundException::class);
    Http::assertSent(fn ($request) => $request['content'] === 'Oops.');
});

it('ignores interaction types without handlers', function (int $type) {
    Http::fake();

    $this->webhook(interactionPayload($type, ['custom_id' => 'x'], 'none'))->assertStatus(202);

    Http::assertNothingSent();
})->with(['autocomplete' => 4, 'modal' => 5]);

it('offers the interaction data', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);

    $this->webhook(commandPayload());

    $interaction = Probe::$interaction;

    expect($interaction->user->id)->toBe('500000000000000001')
        ->and($interaction->user->displayName())->toBe('Tester')
        ->and($interaction->guild->id)->toBe('300000000000000001')
        ->and($interaction->channel->name)->toBe('general')
        ->and($interaction->ackMode)->toBe(AckMode::Defer)
        ->and($interaction->get('member.roles'))->toBe(['600000000000000001'])
        ->and(print_r($interaction, true))->not->toContain('interaction-token');
});

it('passes wildcards and selected values', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);
    Discord::select('shop:*:*', Probe::class);

    $this->webhook(interactionPayload(3, ['custom_id' => 'shop:7:a:b', 'component_type' => 3, 'values' => ['rod']], 'update'));

    expect(Probe::$interaction->wildcards)->toBe(['7', 'a:b'])
        ->and(Probe::$interaction->wildcard(1))->toBe('a:b')
        ->and(Probe::$interaction->wildcard(2))->toBeNull()
        ->and(Probe::$interaction->values())->toBe(['rod']);
});

it('prefers handlers of the bot', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);
    Discord::bot('main')->command('daily', SecretProbe::class);

    $this->webhook(commandPayload());

    expect(Probe::$calls)->toBe([SecretProbe::class]);
});

it('runs all listeners even if one fails', function () {
    Exceptions::fake();
    Discord::on('GUILD_MEMBER_ADD', BrokenListener::class);
    Discord::on('GUILD_MEMBER_ADD', Listener::class);

    $this->webhook(eventPayload('GUILD_MEMBER_ADD', ['guild_id' => '300000000000000001']))->assertStatus(202);

    Exceptions::assertReported(RuntimeException::class);
    expect(Probe::$events)->toHaveCount(1)
        ->and(Probe::$events[0]->get('guild_id'))->toBe('300000000000000001');
});

it('accepts events nobody listens to', function () {
    $this->webhook(eventPayload('GATEWAY_STATUS', ['state' => 'online']))->assertStatus(202);

    expect(Probe::$events)->toBe([]);
});

it('does not allow pings unless asked to', function () {
    expect(Reply::text('@everyone')->toArray()['allowed_mentions'])->toBe(['parse' => []])
        ->and(Reply::raw(['content' => '@everyone'])->toArray()['allowed_mentions'])->toBe(['parse' => []])
        ->and(Reply::text('hi')->allowMentions(['users' => ['1']])->toArray()['allowed_mentions'])->toBe(['users' => ['1']]);
});

it('tells the user if the job was aborted', function () {
    Http::fake(['discord.com/*' => Http::response(['id' => '1'])]);

    (new ProcessDiscordEvent(Event::fromArray(commandPayload())))->failed();
    (new ProcessDiscordEvent(Event::fromArray(commandPayload(ok: false))))->failed();
    (new ProcessDiscordEvent(Event::fromArray(eventPayload('GUILD_MEMBER_ADD'))))->failed();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->method() === 'PATCH' && $request['content'] === 'Oops.');
});
