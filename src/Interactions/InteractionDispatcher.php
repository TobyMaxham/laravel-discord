<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Psr\Log\LoggerInterface;
use Throwable;
use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\Command;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Exceptions\HandlerNotFoundException;
use TobyMaxham\Discord\Replies\Reply;

final readonly class InteractionDispatcher
{
    public function __construct(
        private Container $container,
        private HandlerRegistry $registry,
        private Responder $responder,
        private ExceptionHandler $exceptions,
        private LoggerInterface $log,
        private Repository $config,
    ) {
    }

    public function dispatch(Event $event): void
    {
        $interaction = Interaction::fromEvent($event);
        $context = ['bot' => $event->bot, 'event' => $event->id, 'name' => $interaction->name()];

        if (! $event->acknowledged) {
            $this->log->warning('Discord interaction skipped, the gateway could not acknowledge it.', $context);

            return;
        }

        $type = $interaction->handlerType();

        if ($type === null) {
            $this->log->warning("Discord interaction type {$interaction->type->name} is not supported.", $context);

            return;
        }

        try {
            $this->responder->reply($interaction, $this->handle($interaction, $type));
        } catch (Throwable $e) {
            $this->exceptions->report($e);
            $this->sendError($interaction);
        }
    }

    /**
     * Tells the user that no answer will come, for jobs that were aborted.
     */
    public function fail(Event $event): void
    {
        if ($event->isInteraction() && $event->acknowledged) {
            $this->sendError(Interaction::fromEvent($event));
        }
    }

    private function handle(Interaction $interaction, HandlerType $type): Reply
    {
        [$registration, $wildcards] = $this->registry->find($interaction->bot, $type, $interaction->name())
            ?? throw new HandlerNotFoundException("No {$type->name} handler for [{$interaction->name()}] on bot [{$interaction->bot}].");

        $handler = $this->container->make($registration->handler);
        $reply = $handler->handle($interaction->withWildcards($wildcards));

        return $handler instanceof Command && $handler->isEphemeral() ? $reply->ephemeral() : $reply;
    }

    private function sendError(Interaction $interaction): void
    {
        try {
            $this->responder->error($interaction, $this->config->get('discord.error_message'));
        } catch (Throwable $e) {
            $this->exceptions->report($e);
        }
    }
}
