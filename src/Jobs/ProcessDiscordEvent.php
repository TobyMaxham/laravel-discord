<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Interactions\InteractionDispatcher;
use TobyMaxham\Discord\Webhook\EventProcessor;

/**
 * Encrypted because the payload contains the interaction token.
 */
final class ProcessDiscordEvent implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public readonly Event $event,
        public int $timeout = 60,
    ) {
    }

    public function handle(EventProcessor $processor): void
    {
        $processor->process($this->event);
    }

    /**
     * Called by the worker, usually because of a timeout.
     */
    public function failed(): void
    {
        app(InteractionDispatcher::class)->fail($this->event);
    }
}
