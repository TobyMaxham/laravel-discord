<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use SensitiveParameter;
use TobyMaxham\Discord\Exceptions\RequestException;

class DiscordApi
{
    public const string URL = 'https://discord.com/api/v10';

    private const string USER_AGENT = 'DiscordBot (https://packagist.org/packages/tobymaxham/laravel-discord, 1.0)';

    private const int ATTEMPTS = 4;

    public function __construct(private readonly Factory $http)
    {
    }

    /**
     * @param  array<mixed>  $data  JSON body, or the query for GET requests
     * @param  float  $budget  seconds after which no further attempt is made
     * @return array<mixed>
     *
     * @throws RequestException
     */
    public function request(
        string $method,
        string $path,
        array $data = [],
        #[SensitiveParameter]
        ?string $token = null,
        float $budget = 30,
    ): array {
        $method = strtoupper($method);
        $path = '/'.ltrim($path, '/');
        $deadline = microtime(true) + $budget;

        for ($attempt = 1; ; $attempt++) {
            $response = $this->send($method, $path, $data, $token, min(5, $deadline - microtime(true)));

            if ($response?->successful()) {
                return $response->json() ?? [];
            }

            $delay = $this->retryDelay($response, $attempt);

            if ($delay === null || $attempt === self::ATTEMPTS || microtime(true) + $delay >= $deadline) {
                throw $response
                    ? RequestException::fromResponse($method, $path, $response)
                    : RequestException::connectionFailed($method, $path);
            }

            Sleep::for((int) ceil($delay * 1000))->milliseconds();
        }
    }

    /**
     * @param  array<mixed>  $data
     */
    private function send(
        string $method,
        string $path,
        array $data,
        #[SensitiveParameter]
        ?string $token,
        float $timeout,
    ): ?Response {
        $request = $this->http
            ->withUserAgent(self::USER_AGENT)
            ->acceptJson()
            ->connectTimeout(max(0.1, $timeout))
            ->timeout(max(0.1, $timeout));

        if ($token !== null) {
            $request->withToken($token, 'Bot');
        }

        $options = match (true) {
            $method === 'GET' => ['query' => $data],
            $data === [] && $method !== 'PUT' => [],
            default => ['json' => $data],
        };

        try {
            return $request->send($method, self::URL.$path, $options);
        } catch (ConnectionException) {
            // The original message contains the full URL and with it the interaction token.
            return null;
        }
    }

    /**
     * Seconds to wait before the next attempt, null if a retry is pointless.
     */
    private function retryDelay(?Response $response, int $attempt): ?float
    {
        if ($response?->status() === 429) {
            return (float) ($response->json('retry_after') ?? ($response->header('Retry-After') ?: 1));
        }

        if ($response === null || $response->serverError()) {
            return 0.25 * 2 ** ($attempt - 1);
        }

        return null;
    }
}
