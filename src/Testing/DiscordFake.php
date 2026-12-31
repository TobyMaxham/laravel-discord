<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Testing;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use TobyMaxham\Discord\Bots\BotRepository;
use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\DiscordManager;
use TobyMaxham\Discord\Enums\ComponentType;
use TobyMaxham\Discord\Enums\InteractionType;
use TobyMaxham\Discord\Enums\OptionType;
use TobyMaxham\Discord\Event;
use TobyMaxham\Discord\Http\DiscordApi;
use TobyMaxham\Discord\Http\DiscordClient;
use TobyMaxham\Discord\Webhook\EventProcessor;

class DiscordFake extends DiscordManager
{
    private const string APPLICATION = '100000000000000001';

    private readonly FakeDiscordApi $api;

    public function __construct(Container $container, HandlerRegistry $registry, BotRepository $bots)
    {
        parent::__construct($container, $registry, $bots);

        $this->api = new FakeDiscordApi($container->make(Factory::class));
        $container->instance(DiscordApi::class, $this->api);
    }

    public function client(?string $bot = null): DiscordClient
    {
        return new DiscordClient($this->api, 'fake-token');
    }

    /**
     * Runs a command, e.g. runCommand('shop item buy', ['amount' => 2]).
     *
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $overrides  merged into the raw interaction
     */
    public function runCommand(string $command, array $options = [], array $overrides = [], ?string $bot = null): static
    {
        $names = explode(' ', $command);
        $name = array_shift($names);
        $data = [];

        foreach ($options as $option => $value) {
            $data[] = ['name' => $option, 'type' => $this->optionType($value)->value, 'value' => $value];
        }

        // Wrap from the inside out: first the subcommand, then its group.
        foreach (array_reverse($names) as $depth => $nested) {
            $type = $depth === 0 ? OptionType::Subcommand : OptionType::SubcommandGroup;
            $data = [['name' => $nested, 'type' => $type->value, 'options' => $data]];
        }

        return $this->interact(InteractionType::Command, ['name' => $name, 'options' => $data], $overrides, $bot);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function pressButton(string $customId, array $overrides = [], ?string $bot = null): static
    {
        return $this->interact(InteractionType::Component, [
            'custom_id' => $customId,
            'component_type' => ComponentType::Button->value,
        ], $overrides, $bot);
    }

    /**
     * @param  list<string>  $values
     * @param  array<string, mixed>  $overrides
     */
    public function choose(string $customId, array $values, array $overrides = [], ?string $bot = null): static
    {
        return $this->interact(InteractionType::Component, [
            'custom_id' => $customId,
            'component_type' => ComponentType::StringSelect->value,
            'values' => $values,
        ], $overrides, $bot);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function receive(string $event, array $data = [], ?string $bot = null): static
    {
        $this->container->make(EventProcessor::class)->process(new Event(
            id: Str::random(32),
            type: $event,
            bot: $bot ?? $this->bots->get()->name,
            botId: self::APPLICATION,
            data: $data,
        ));

        return $this;
    }

    /**
     * @param  string|Closure(array<string, mixed>): bool|null  $expected  the text, or a check of the message
     */
    public function assertReplied(string|Closure|null $expected = null): static
    {
        $replies = $this->replies();
        Assert::assertNotEmpty($replies, 'No reply was sent.');

        if (is_string($expected)) {
            Assert::assertContains($expected, array_column($replies, 'content'), 'No reply has the expected text.');
        } elseif ($expected !== null) {
            Assert::assertTrue(array_any($replies, $expected), 'No reply matches the given check.');
        }

        return $this;
    }

    public function assertNotReplied(): static
    {
        Assert::assertEmpty($this->replies(), 'An unexpected reply was sent.');

        return $this;
    }

    /**
     * @param  string|Closure(array<string, mixed>): bool|null  $expected
     */
    public function assertMessageSent(string $channelId, string|Closure|null $expected = null): static
    {
        return $this->assertRequested('POST', "/channels/{$channelId}/messages", match (true) {
            is_string($expected) => fn (array $data) => ($data['content'] ?? null) === $expected,
            default => $expected,
        });
    }

    /**
     * @param  Closure(array<mixed>): bool|null  $check
     */
    public function assertRequested(string $method, string $path, ?Closure $check = null): static
    {
        $found = array_any($this->api->requests, fn (array $request) => $request['method'] === strtoupper($method)
            && $request['path'] === $path
            && ($check === null || $check($request['data'])));

        Assert::assertTrue($found, "Expected request [{$method} {$path}] was not sent.");

        return $this;
    }

    public function assertNothingSent(): static
    {
        Assert::assertEmpty($this->api->requests, 'Unexpected requests were sent to Discord.');

        return $this;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $overrides
     */
    private function interact(InteractionType $type, array $data, array $overrides, ?string $bot): static
    {
        return $this->receive(Event::INTERACTION, array_replace_recursive([
            'id' => '200000000000000001',
            'application_id' => self::APPLICATION,
            'token' => 'fake-interaction-token',
            'type' => $type->value,
            'guild_id' => '300000000000000001',
            'channel_id' => '400000000000000001',
            'member' => [
                'user' => ['id' => '500000000000000001', 'username' => 'tester', 'global_name' => 'Tester'],
                'roles' => [],
            ],
            'data' => $data,
        ], $overrides), $bot);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function replies(): array
    {
        $replies = [];

        foreach ($this->api->requests as ['path' => $path, 'data' => $data]) {
            if (str_starts_with($path, '/webhooks/')) {
                $replies[] = $data;
            } elseif (str_starts_with($path, '/interactions/')) {
                $replies[] = $data['data'];
            }
        }

        return $replies;
    }

    private function optionType(mixed $value): OptionType
    {
        return match (true) {
            is_bool($value) => OptionType::Boolean,
            is_int($value) => OptionType::Integer,
            is_float($value) => OptionType::Number,
            default => OptionType::String,
        };
    }
}
