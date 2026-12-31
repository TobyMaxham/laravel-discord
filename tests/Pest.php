<?php

declare(strict_types=1);

use TobyMaxham\Discord\Tests\Fixtures\Probe;
use TobyMaxham\Discord\Tests\TestCase;

pest()->extend(TestCase::class)->beforeEach(fn () => Probe::reset())->in('Feature', 'Unit');

/**
 * @param  array<string, mixed>  $data
 * @return array<string, mixed>
 */
function eventPayload(string $type, array $data = [], string $id = 'event-1', string $bot = 'main'): array
{
    return [
        'version' => 1,
        'id' => $id,
        'type' => $type,
        'bot' => ['key' => $bot, 'id' => '100000000000000001'],
        'sequence' => 42,
        'received_at' => '2026-01-01T12:00:00Z',
        'data' => $data,
    ];
}

/**
 * @param  array<string, mixed>  $data
 * @return array<string, mixed>
 */
function interactionPayload(int $type, array $data, string $mode, bool $ok = true, string $bot = 'main'): array
{
    return [
        ...eventPayload('INTERACTION_CREATE', [
            'id' => '200000000000000001',
            'application_id' => '100000000000000001',
            'token' => 'interaction-token',
            'type' => $type,
            'guild_id' => '300000000000000001',
            'guild_locale' => 'de',
            'channel_id' => '400000000000000001',
            'channel' => ['id' => '400000000000000001', 'name' => 'general', 'type' => 0],
            'locale' => 'de',
            'member' => ['roles' => ['600000000000000001'], 'user' => [
                'id' => '500000000000000001', 'username' => 'tester', 'global_name' => 'Tester',
            ]],
            'data' => $data,
        ], bot: $bot),
        'ack' => ['mode' => $mode, 'ok' => $ok],
    ];
}

/**
 * @param  array<string, mixed>  $data
 * @return array<string, mixed>
 */
function commandPayload(string $mode = 'defer', array $data = ['name' => 'daily'], bool $ok = true): array
{
    return interactionPayload(2, $data, $mode, $ok);
}

/**
 * @return array<string, mixed>
 */
function buttonPayload(string $customId, string $mode = 'update'): array
{
    return interactionPayload(3, ['custom_id' => $customId, 'component_type' => 2], $mode);
}
