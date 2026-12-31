<?php

declare(strict_types=1);

namespace TobyMaxham\Discord;

use TobyMaxham\Discord\Enums\AckMode;

final readonly class Event
{
    public const string INTERACTION = 'INTERACTION_CREATE';

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $id,
        public string $type,
        public string $bot,
        public ?string $botId = null,
        public int $sequence = 0,
        public ?string $receivedAt = null,
        public ?AckMode $ackMode = null,
        public bool $acknowledged = true,
        public array $data = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            id: (string) $payload['id'],
            type: (string) $payload['type'],
            bot: (string) $payload['bot']['key'],
            botId: isset($payload['bot']['id']) ? (string) $payload['bot']['id'] : null,
            sequence: (int) ($payload['sequence'] ?? 0),
            receivedAt: $payload['received_at'] ?? null,
            ackMode: AckMode::tryFrom($payload['ack']['mode'] ?? ''),
            acknowledged: (bool) ($payload['ack']['ok'] ?? true),
            data: $payload['data'] ?? [],
        );
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->data, $key, $default);
    }

    public function isInteraction(): bool
    {
        return $this->type === self::INTERACTION;
    }
}
