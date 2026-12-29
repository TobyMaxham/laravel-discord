<?php

declare(strict_types=1);

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use TobyMaxham\Discord\Facades\Discord;
use TobyMaxham\Discord\Jobs\ProcessDiscordEvent;
use TobyMaxham\Discord\Webhook\VerifyGatewaySignature;

it('queues a signed event', function () {
    Bus::fake();
    config(['discord.queue' => ['connection' => 'redis', 'name' => 'bots', 'timeout' => 45]]);

    $this->webhook(commandPayload())->assertStatus(202);

    Bus::assertDispatched(fn (ProcessDiscordEvent $job) => $job->event->id === 'event-1'
        && $job->event->botId === '100000000000000001'
        && $job->connection === 'redis'
        && $job->queue === 'bots'
        && $job->timeout === 45
        && $job->tries === 1);
});

it('rejects a wrong signature', function () {
    Bus::fake();

    $this->webhook(commandPayload(), secret: 'other')->assertStatus(401);

    Bus::assertNothingDispatched();
});

it('rejects a changed body', function () {
    $signature = 'v1='.hash_hmac('sha256', time().'.{"id":"a"}', 'test-secret');

    $this->call('POST', '/discord/webhook', server: [
        'HTTP_X_GATEWAY_TIMESTAMP' => (string) time(),
        'HTTP_X_GATEWAY_SIGNATURE' => $signature,
    ], content: '{"id":"b"}')->assertStatus(401);
});

it('rejects timestamps that are too far off', function (int $offset, int $status) {
    Bus::fake();
    $this->freezeSecond();

    $this->webhook(commandPayload(), timestamp: now()->getTimestamp() + $offset)->assertStatus($status);
})->with([[-301, 401], [301, 401], [-300, 202], [300, 202]]);

it('rejects a missing signature', function () {
    $this->postJson('/discord/webhook', commandPayload())->assertStatus(401);
});

it('rejects everything without a configured secret', function (?string $secret) {
    config(['discord.webhook.secret' => $secret]);

    $this->webhook(commandPayload(), secret: '')->assertStatus(401);
})->with([null, '']);

it('rejects a payload without the required fields', function () {
    $this->webhook(['id' => 'event-1'])->assertStatus(422);
});

it('drops duplicates for 48 hours', function () {
    Bus::fake();

    $this->webhook(commandPayload())->assertStatus(202);
    $this->travel(47)->hours();
    $this->webhook(commandPayload(), timestamp: now()->getTimestamp())->assertStatus(202);
    Bus::assertDispatchedTimes(ProcessDiscordEvent::class, 1);

    $this->travel(2)->hours();
    $this->webhook(commandPayload(), timestamp: now()->getTimestamp())->assertStatus(202);
    Bus::assertDispatchedTimes(ProcessDiscordEvent::class, 2);
});

it('accepts the event again if dispatching failed', function () {
    $bus = Mockery::mock(Dispatcher::class);
    $bus->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('queue down'));
    $bus->shouldReceive('dispatch')->once();
    $this->app->instance(Dispatcher::class, $bus);

    $this->webhook(commandPayload())->assertStatus(500);
    $this->webhook(commandPayload())->assertStatus(202);
});

it('skips the queue for ack mode none', function () {
    Bus::fake();

    $this->webhook(buttonPayload('open:1', 'none'))->assertStatus(202);

    Bus::assertDispatchedAfterResponse(ProcessDiscordEvent::class);
});

it('has neither session nor csrf protection inside the web group', function () {
    Route::middleware('web')->group(fn () => Discord::webhook('/inside-web'));
    Route::getRoutes()->refreshNameLookups();

    $route = collect(Route::getRoutes()->getRoutes())->first(fn ($route) => $route->uri() === 'inside-web');

    expect(Route::gatherRouteMiddleware($route))->toBe([VerifyGatewaySignature::class]);
});

it('encrypts the job on the queue', function () {
    Schema::create('jobs', function ($table) {
        $table->id();
        $table->string('queue');
        $table->longText('payload');
        $table->unsignedTinyInteger('attempts');
        $table->unsignedInteger('reserved_at')->nullable();
        $table->unsignedInteger('available_at');
        $table->unsignedInteger('created_at');
    });
    config(['discord.queue.connection' => 'database']);

    $this->webhook(commandPayload())->assertStatus(202);

    expect(DB::table('jobs')->value('queue'))->toBe('discord')
        ->and(DB::table('jobs')->value('payload'))->not->toContain('interaction-token')
        ->and(is_subclass_of(ProcessDiscordEvent::class, ShouldBeEncrypted::class))->toBeTrue();
});
