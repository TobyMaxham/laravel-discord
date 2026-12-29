<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Orchestra\Testbench\TestCase as Orchestra;
use TobyMaxham\Discord\DiscordServiceProvider;
use TobyMaxham\Discord\Facades\Discord;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake();
        Discord::webhook('/discord/webhook');
    }

    protected function getPackageProviders($app): array
    {
        return [DiscordServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'cache.default' => 'array',
            'queue.default' => 'sync',
            'discord.gateway' => ['url' => 'https://gateway.example.com', 'key' => 'dgw_test'],
            'discord.webhook' => ['url' => 'https://app.example.com/discord/webhook', 'secret' => 'test-secret'],
            'discord.bots' => ['main' => ['token' => 'bot-token', 'intents' => 'GUILDS, GUILD_MEMBERS']],
            'discord.error_message' => 'Oops.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function webhook(array $payload, string $secret = 'test-secret', ?int $timestamp = null): TestResponse
    {
        $body = json_encode($payload);
        $timestamp ??= time();

        return $this->call('POST', '/discord/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_GATEWAY_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_GATEWAY_SIGNATURE' => 'v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret),
        ], content: $body);
    }
}
