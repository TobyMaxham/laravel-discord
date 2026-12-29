<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Exceptions;

use Illuminate\Http\Client\Response;

class RequestException extends DiscordException
{
    /**
     * @param  array<mixed>  $errors
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly int $discordCode = 0,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function fromResponse(string $method, string $path, Response $response): self
    {
        $code = (int) $response->json('code');
        $message = $response->json('message') ?? 'unknown error';

        return new self(
            sprintf('Discord answered %s %s with %d (%d): %s', $method, self::redact($path), $response->status(), $code, $message),
            $response->status(),
            $code,
            (array) $response->json('errors', []),
        );
    }

    public static function connectionFailed(string $method, string $path): self
    {
        return new self(sprintf('Could not reach Discord for %s %s.', $method, self::redact($path)));
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return array_filter(['discord_errors' => $this->errors]);
    }

    // Webhook and interaction URLs contain a token.
    private static function redact(string $path): string
    {
        return (string) preg_replace('#((?:webhooks|interactions)/[^/?]+/)[^/?]+#', '$1***', $path);
    }
}
