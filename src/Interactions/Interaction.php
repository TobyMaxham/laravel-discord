<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

use SensitiveParameter;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Enums\ComponentType;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Enums\InteractionType;
use TobyMaxham\Discord\Event;

final readonly class Interaction
{
    /**
     * @param  list<string>  $wildcards
     * @param  array<string, mixed>  $data
     */
    private function __construct(
        public string $id,
        public string $applicationId,
        #[SensitiveParameter]
        private string $token,
        public string $bot,
        public InteractionType $type,
        public AckMode $ackMode,
        public User $user,
        public ?Guild $guild,
        public ?Channel $channel,
        public Options $options,
        public array $wildcards,
        #[SensitiveParameter]
        private array $data,
    ) {
    }

    public static function fromEvent(Event $event): self
    {
        $data = $event->data;
        $type = InteractionType::from($data['type']);
        $channel = $data['channel'] ?? (isset($data['channel_id']) ? ['id' => $data['channel_id']] : null);

        return new self(
            id: (string) $data['id'],
            applicationId: (string) $data['application_id'],
            token: $data['token'],
            bot: $event->bot,
            type: $type,
            ackMode: $event->ackMode ?? $type->defaultAckMode(),
            user: User::fromArray($data['member']['user'] ?? $data['user']),
            guild: isset($data['guild_id']) ? new Guild((string) $data['guild_id'], $data['guild_locale'] ?? null) : null,
            channel: $channel ? Channel::fromArray($channel) : null,
            options: Options::fromArray($data['data'] ?? []),
            wildcards: [],
            data: $data,
        );
    }

    /**
     * @param  list<string>  $wildcards
     */
    public function withWildcards(array $wildcards): self
    {
        return clone($this, ['wildcards' => $wildcards]);
    }

    /**
     * Name of the command or custom_id of the component.
     */
    public function name(): string
    {
        return $this->data['data']['name'] ?? $this->data['data']['custom_id'] ?? '';
    }

    public function handlerType(): ?HandlerType
    {
        return match ($this->type) {
            InteractionType::Command => HandlerType::Command,
            InteractionType::Component => $this->get('data.component_type') === ComponentType::Button->value
                ? HandlerType::Button
                : HandlerType::Select,
            default => null,
        };
    }

    public function subcommand(): ?string
    {
        return $this->options->subcommand;
    }

    public function subcommandGroup(): ?string
    {
        return $this->options->group;
    }

    public function option(string $name, mixed $default = null): mixed
    {
        return $this->options->get($name, $default);
    }

    public function customId(): ?string
    {
        return $this->data['data']['custom_id'] ?? null;
    }

    public function wildcard(int $index = 0): ?string
    {
        return $this->wildcards[$index] ?? null;
    }

    /**
     * Selected values of a select menu.
     *
     * @return list<string>
     */
    public function values(): array
    {
        return $this->data['data']['values'] ?? [];
    }

    public function locale(): ?string
    {
        return $this->data['locale'] ?? null;
    }

    /**
     * Access to the raw payload, e.g. get('member.roles').
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->data, $key, $default);
    }

    /**
     * The raw payload from Discord. It contains the interaction token, so do not log it.
     *
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->data;
    }

    public function token(): string
    {
        return $this->token;
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'id' => $this->id,
            'bot' => $this->bot,
            'type' => $this->type,
            'name' => $this->name(),
            'user' => $this->user,
            'options' => $this->options,
        ];
    }
}
