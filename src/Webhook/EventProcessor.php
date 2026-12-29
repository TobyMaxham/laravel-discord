<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Webhook;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;
use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Interactions\InteractionDispatcher;

final readonly class EventProcessor
{
    public function __construct(
        private Container $container,
        private HandlerRegistry $registry,
        private InteractionDispatcher $interactions,
        private ExceptionHandler $exceptions,
    ) {
    }

    public function process(Event $event): void
    {
        if ($event->isInteraction()) {
            $this->interactions->dispatch($event);
        }

        foreach ($this->registry->for($event->bot, HandlerType::Event) as $registration) {
            if ($registration->pattern->match($event->type) === null) {
                continue;
            }

            // One broken listener must not keep the others from running.
            try {
                $this->container->make($registration->handler)->handle($event);
            } catch (Throwable $e) {
                $this->exceptions->report($e);
            }
        }
    }
}
