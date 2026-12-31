<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Webhook;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Factory as Cache;
use Illuminate\Contracts\Config\Repository;
use Throwable;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Jobs\ProcessDiscordEvent;

final readonly class EventReceiver
{
    private const int REMEMBER_FOR = 48 * 60 * 60;

    public function __construct(
        private Dispatcher $bus,
        private Cache $cache,
        private Repository $config,
    ) {
    }

    public function receive(Event $event): void
    {
        $cache = $this->cache->store($this->config->get('discord.cache_store'));
        $key = 'discord:event:'.$event->id;

        if (! $cache->add($key, true, self::REMEMBER_FOR)) {
            return;
        }

        try {
            $this->dispatch($event);
        } catch (Throwable $e) {
            $cache->forget($key);

            throw $e;
        }
    }

    private function dispatch(Event $event): void
    {
        $job = new ProcessDiscordEvent($event, (int) $this->config->get('discord.queue.timeout', 60));

        // Discord only waits three seconds here, that is too short for a queue.
        if ($event->ackMode === AckMode::None) {
            $this->bus->dispatchAfterResponse($job);

            return;
        }

        $this->bus->dispatch(
            $job->onConnection($this->config->get('discord.queue.connection'))
                ->onQueue($this->config->get('discord.queue.name')),
        );
    }
}
