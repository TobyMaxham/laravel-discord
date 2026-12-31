<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use Illuminate\Contracts\Container\Container;
use TobyMaxham\Discord\Command;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Exceptions\ConfigurationException;

/**
 * Derives what the gateway has to know from the registered handlers.
 */
final readonly class GatewaySettings
{
    public function __construct(
        private HandlerRegistry $registry,
        private Container $container,
    ) {
    }

    /**
     * @return list<string>
     */
    public function events(string $bot): array
    {
        $events = ['INTERACTION_CREATE'];

        foreach ($this->registry->for($bot, HandlerType::Event) as $registration) {
            if ($registration->pattern->hasWildcard()) {
                return ['*'];
            }

            $events[] = $registration->pattern->value;
        }

        // Status changes are always sent, the gateway does not need them in the list.
        return array_values(array_unique(array_diff($events, ['GATEWAY_STATUS'])));
    }

    /**
     * @return list<array{match: string, mode: string}>
     */
    public function ackRules(string $bot): array
    {
        $rules = [
            ...$this->rules($this->registry->for($bot, HandlerType::Command)),
            ...$this->rules($this->registry->for($bot, HandlerType::Button, HandlerType::Select)),
        ];

        return array_map(
            fn (string $match, AckMode $mode) => ['match' => $match, 'mode' => $mode->value],
            array_keys($rules),
            $rules,
        );
    }

    /**
     * @param  list<Registration>  $registrations
     * @return array<string, AckMode>
     */
    private function rules(array $registrations): array
    {
        $custom = array_filter($registrations, fn (Registration $r) => $this->mode($r) !== $r->type->defaultAckMode());
        $rules = [];

        foreach ($registrations as $registration) {
            $mode = $this->mode($registration);
            $pattern = $registration->pattern;

            // A handler with the default mode only needs a rule if a broader one would catch it.
            if ($mode === $registration->type->defaultAckMode() && ! $this->isCovered($pattern, $custom)) {
                continue;
            }

            if (! $pattern->isSupportedByGateway()) {
                throw new ConfigurationException(
                    "[{$pattern->value}] needs its own ack rule, but the gateway only supports a wildcard at the end.",
                );
            }

            $match = $registration->type->ackPrefix().':'.$pattern->value;

            if (($rules[$match] ?? $mode) !== $mode) {
                throw new ConfigurationException("The handlers for [{$pattern->value}] use different ack modes.");
            }

            $rules[$match] = $mode;
        }

        return $rules;
    }

    /**
     * @param  array<Registration>  $custom
     */
    private function isCovered(Pattern $pattern, array $custom): bool
    {
        return array_any($custom, fn (Registration $r) => $r->pattern->value === $pattern->value
            || ($r->pattern->hasWildcard() && str_starts_with($pattern->prefix(), $r->pattern->prefix())));
    }

    private function mode(Registration $registration): AckMode
    {
        if ($registration->type === HandlerType::Command) {
            /** @var Command $command */
            $command = $this->container->make($registration->handler);

            return $command->ackMode();
        }

        return $registration->ack ?? AckMode::Update;
    }
}
