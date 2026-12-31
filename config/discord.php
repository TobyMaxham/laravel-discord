<?php

declare(strict_types=1);

return [

    'gateway' => [
        'url' => env('DISCORD_GATEWAY_URL'),
        'key' => env('DISCORD_GATEWAY_KEY'),
    ],

    'webhook' => [
        'url' => env('DISCORD_WEBHOOK_URL'),
        'secret' => env('DISCORD_WEBHOOK_SECRET'),
    ],

    /*
     * The array key is the name of the bot at the gateway (a-z, 0-9, - and _).
     * Add more entries to run several bots in one app.
     */
    'bots' => [
        env('DISCORD_BOT_NAME', 'main') => [
            'token' => env('DISCORD_BOT_TOKEN'),
            'intents' => env('DISCORD_BOT_INTENTS', 'GUILDS'),
            'presence' => [
                'status' => env('DISCORD_BOT_STATUS', 'online'),
                'activity' => [
                    'type' => env('DISCORD_BOT_ACTIVITY_TYPE', 'playing'),
                    'name' => env('DISCORD_BOT_ACTIVITY'),
                    'url' => env('DISCORD_BOT_ACTIVITY_URL'),
                ],
            ],
        ],
    ],

    /*
     * Keep the timeout below the retry_after value of the queue connection,
     * otherwise a slow job is started a second time.
     */
    'queue' => [
        'connection' => env('DISCORD_QUEUE_CONNECTION'),
        'name' => env('DISCORD_QUEUE', 'discord'),
        'timeout' => (int) env('DISCORD_QUEUE_TIMEOUT', 60),
    ],

    // Has to be shared between all web servers, so neither "array" nor "file" behind a load balancer.
    'cache_store' => env('DISCORD_CACHE_STORE'),

    'error_message' => env('DISCORD_ERROR_MESSAGE', 'Something went wrong. Please try again later.'),

];
