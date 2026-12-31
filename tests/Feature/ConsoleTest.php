<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Facades\Discord;
use TobyMaxham\Discord\Tests\Fixtures\Listener;
use TobyMaxham\Discord\Tests\Fixtures\Probe;
use TobyMaxham\Discord\Tests\Fixtures\SecretProbe;
use TobyMaxham\Discord\Tests\Fixtures\ShopCommand;

it('connects the bot with events and ack rules', function () {
    Http::fake(['gateway.example.com/*' => Http::response(['data' => ['key' => 'main', 'state' => 'connecting']], 201)]);
    Discord::command('daily', Probe::class);
    Discord::command('profile', SecretProbe::class);
    Discord::button('open:*', Probe::class, AckMode::None);
    Discord::button('open:rules', Probe::class);
    Discord::button('fish:*:sell', Probe::class);
    Discord::on('GUILD_MEMBER_ADD', Listener::class);
    Discord::on('GATEWAY_STATUS', Listener::class);

    $this->artisan('discord:connect')->expectsOutputToContain('connecting')->assertSuccessful();

    Http::assertSent(fn ($request) => $request->method() === 'PUT'
        && $request->url() === 'https://gateway.example.com/v1/bots/main'
        && $request->hasHeader('Authorization', 'Bearer dgw_test')
        && $request->data() === [
            'token' => 'bot-token',
            'webhook_url' => 'https://app.example.com/discord/webhook',
            'enabled' => true,
            'intents' => ['GUILDS', 'GUILD_MEMBERS'],
            'events' => ['INTERACTION_CREATE', 'GUILD_MEMBER_ADD'],
            'presence' => ['status' => 'online'],
            'ack' => [
                ['match' => 'command:profile', 'mode' => 'defer_ephemeral'],
                ['match' => 'component:open:rules', 'mode' => 'update'],
                ['match' => 'component:open:*', 'mode' => 'none'],
            ],
        ]);
});

it('sends the activity', function () {
    Http::fake(['gateway.example.com/*' => Http::response(['data' => ['state' => 'online']])]);
    config(['discord.bots.main.presence' => ['status' => 'idle', 'activity' => ['type' => 'playing', 'name' => '/help', 'url' => null]]]);

    $this->artisan('discord:connect', ['bot' => 'main'])->assertSuccessful();

    Http::assertSent(fn ($request) => $request['presence'] === ['status' => 'idle', 'activity' => ['type' => 'playing', 'name' => '/help']]);
});

it('refuses ack rules the gateway cannot express', function (Closure $register, string $message) {
    Http::fake();
    $register();

    $this->artisan('discord:connect')->expectsOutputToContain($message)->assertFailed();

    Http::assertNothingSent();
})->with([
    'wildcard in the middle' => [fn () => Discord::button('fish:*:sell', Probe::class, AckMode::None), 'wildcard at the end'],
    'covered by a broader rule' => [
        fn () => Discord::button('fish:*:sell', Probe::class)->button('fish:*', Probe::class, AckMode::None),
        'wildcard at the end',
    ],
    'button and menu disagree' => [
        fn () => Discord::button('shop:*', Probe::class)->select('shop:*', Probe::class, AckMode::None),
        'different ack modes',
    ],
]);

it('names the missing setting', function (string $key, string $env) {
    Http::fake();
    config([$key => null]);

    $this->artisan('discord:connect')->expectsOutputToContain($env)->assertFailed();

    Http::assertNothingSent();
})->with([
    ['discord.gateway.url', 'DISCORD_GATEWAY_URL'],
    ['discord.gateway.key', 'DISCORD_GATEWAY_KEY'],
    ['discord.webhook.url', 'DISCORD_WEBHOOK_URL'],
    ['discord.webhook.secret', 'DISCORD_WEBHOOK_SECRET'],
    ['discord.bots.main.token', 'DISCORD_BOT_TOKEN'],
]);

it('shows errors of the gateway', function () {
    Http::fake(['gateway.example.com/*' => Http::response(['message' => 'unknown intent'], 422)]);

    $this->artisan('discord:connect')->expectsOutputToContain('422: unknown intent')->assertFailed();
});

it('registers commands globally or for one server', function (array $arguments, string $path) {
    Http::fake([
        'discord.com/api/v10/applications/@me' => Http::response(['id' => '100000000000000001']),
        'discord.com/*' => Http::response([]),
    ]);
    Discord::command('shop', ShopCommand::class);

    $this->artisan('discord:register', $arguments)->expectsOutputToContain('1 command(s)')->assertSuccessful();

    Http::assertSent(fn ($request) => $request->method() === 'PUT'
        && $request->url() === 'https://discord.com/api/v10/applications/100000000000000001'.$path
        && $request->data() === [[
            'type' => 1,
            'name' => 'shop',
            'description' => 'Buy and sell',
            'options' => [
                ['type' => 1, 'name' => 'list', 'description' => 'Show everything', 'options' => []],
                ['type' => 2, 'name' => 'item', 'description' => 'Handle a single item', 'options' => [
                    ['type' => 1, 'name' => 'buy', 'description' => 'Buy an item', 'options' => [
                        [
                            'type' => 3, 'name' => 'name', 'description' => 'Which one', 'required' => true,
                            'choices' => [['name' => 'Fishing rod', 'value' => 'rod']], 'max_length' => 20,
                        ],
                        ['type' => 4, 'name' => 'amount', 'description' => 'How many', 'min_value' => 1, 'max_value' => 10],
                    ]],
                ]],
            ],
        ]]);
})->with([
    'global' => [[], '/commands'],
    'guild' => [['--guild' => '300000000000000001'], '/guilds/300000000000000001/commands'],
]);

it('does not delete existing commands if none are registered', function () {
    Http::fake();

    $this->artisan('discord:register')->expectsOutputToContain('nothing changed')->assertSuccessful();

    Http::assertNothingSent();
});

it('fails for an unknown bot', function (string $command) {
    $this->artisan($command, ['bot' => 'other'])->expectsOutputToContain('[other]')->assertFailed();
})->with(['discord:connect', 'discord:register']);

it('shows the status', function () {
    config(['discord.bots.second' => ['token' => 'x']]);
    Http::fake(['gateway.example.com/v1/bots' => Http::response(['data' => [[
        'key' => 'main', 'state' => 'failed', 'state_reason' => 'invalid_token',
        'state_since' => '2026-01-01T12:00:00Z', 'pending_events' => 3,
    ]]])]);

    $this->artisan('discord:status')->expectsTable(['Bot', 'State', 'Since', 'Pending events'], [
        ['main', 'failed (invalid_token)', '2026-01-01T12:00:00Z', '3'],
        ['second', 'not registered, run discord:connect', '-', '-'],
    ])->assertSuccessful();
});

it('fails if the status is not available', function () {
    Http::fake(['gateway.example.com/*' => Http::response(['message' => 'invalid API key'], 401)]);

    $this->artisan('discord:status')->expectsOutputToContain('invalid API key')->assertFailed();
});

it('creates a command class', function () {
    $file = app_path('Discord/Commands/HelloCommand.php');
    File::delete($file);

    try {
        $this->artisan('make:discord-command', ['name' => 'HelloCommand'])->assertSuccessful();

        require $file;

        Discord::command('hello', 'App\Discord\Commands\HelloCommand');
        Discord::fake()->runCommand('hello')->assertReplied('Hello Tester!');
    } finally {
        File::deleteDirectory(app_path('Discord'));
    }
});
