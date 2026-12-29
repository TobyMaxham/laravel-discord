<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Testing;

use SensitiveParameter;
use TobyMaxham\Discord\Http\DiscordApi;

final class FakeDiscordApi extends DiscordApi
{
    /** @var list<array{method: string, path: string, data: array<mixed>}> */
    public array $requests = [];

    public function request(
        string $method,
        string $path,
        array $data = [],
        #[SensitiveParameter]
        ?string $token = null,
        float $budget = 30,
    ): array {
        $this->requests[] = ['method' => strtoupper($method), 'path' => '/'.ltrim($path, '/'), 'data' => $data];

        return ['id' => (string) (900000000000000000 + count($this->requests))];
    }
}
