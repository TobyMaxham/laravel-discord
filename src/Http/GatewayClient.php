<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Http;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use TobyMaxham\Discord\Exceptions\ConfigurationException;
use TobyMaxham\Discord\Exceptions\GatewayException;

final readonly class GatewayClient
{
    public function __construct(
        private Factory $http,
        private Repository $config,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function bots(): array
    {
        return array_values($this->request('GET', '/v1/bots'));
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function putBot(string $name, array $settings): array
    {
        return $this->request('PUT', '/v1/bots/'.rawurlencode($name), $settings);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<mixed>
     */
    private function request(string $method, string $path, array $data = []): array
    {
        $url = $this->config->get('discord.gateway.url')
            ?: throw ConfigurationException::missing('discord.gateway.url', 'DISCORD_GATEWAY_URL');
        $key = $this->config->get('discord.gateway.key')
            ?: throw ConfigurationException::missing('discord.gateway.key', 'DISCORD_GATEWAY_KEY');

        try {
            $response = $this->http
                ->withToken($key)
                ->acceptJson()
                ->timeout(10)
                ->send($method, rtrim($url, '/').$path, $data === [] ? [] : ['json' => $data]);
        } catch (ConnectionException) {
            throw new GatewayException('Could not reach the gateway. Is discord-gateway running?');
        }

        if (! $response->successful()) {
            throw new GatewayException(sprintf(
                'The gateway answered with %d: %s',
                $response->status(),
                $response->json('message') ?? 'unknown error',
            ), $response->status());
        }

        return $response->json('data') ?? [];
    }
}
