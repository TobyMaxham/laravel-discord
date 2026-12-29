<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

use TobyMaxham\Discord\Enums\HandlerType;

final class HandlerRegistry
{
    /** @var array<string, Registration> */
    private array $registrations = [];

    public function add(Registration $registration): void
    {
        $key = implode('|', [$registration->type->name, $registration->bot, $registration->pattern->value]);

        // Several listeners may share an event, everything else has exactly one handler.
        if ($registration->type === HandlerType::Event) {
            $key .= '|'.$registration->handler;
        }

        $this->registrations[$key] = $registration;
    }

    /**
     * Handlers of a bot in the order they are matched, including those registered for all bots.
     *
     * @return list<Registration>
     */
    public function for(string $bot, HandlerType ...$types): array
    {
        $found = array_filter(
            $this->registrations,
            fn (Registration $r) => in_array($r->type, $types, true) && ($r->bot === null || $r->bot === $bot),
        );

        usort($found, fn (Registration $a, Registration $b) => $a->pattern->compare($b->pattern)
            ?: ($a->bot === null) <=> ($b->bot === null));

        $unique = [];

        foreach ($found as $registration) {
            $key = $registration->type->name.'|'.$registration->pattern->value;

            if ($registration->type === HandlerType::Event) {
                $key .= '|'.$registration->handler;
            }

            $unique[$key] ??= $registration;
        }

        return array_values($unique);
    }

    /**
     * @return array{Registration, list<string>}|null
     */
    public function find(string $bot, HandlerType $type, string $subject): ?array
    {
        foreach ($this->for($bot, $type) as $registration) {
            $wildcards = $registration->pattern->match($subject);

            if ($wildcards !== null) {
                return [$registration, $wildcards];
            }
        }

        return null;
    }
}
