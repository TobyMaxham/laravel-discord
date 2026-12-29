<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Http;

use Illuminate\Support\Str;
use SensitiveParameter;
use TobyMaxham\Discord\Replies\Reply;

final readonly class DiscordClient
{
    public function __construct(
        private DiscordApi $api,
        #[SensitiveParameter]
        private string $token,
    ) {
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public function request(string $method, string $path, array $data = []): array
    {
        return $this->api->request($method, $path, $data, $this->token);
    }

    /**
     * @return array<mixed> the created message
     */
    public function sendMessage(string $channelId, string|Reply $message): array
    {
        // With the nonce Discord drops the second message if a retry follows a lost response.
        return $this->request('POST', "/channels/{$channelId}/messages", $this->message($message) + [
            'nonce' => Str::random(25),
            'enforce_nonce' => true,
        ]);
    }

    /**
     * @return array<mixed> the updated message
     */
    public function editMessage(string $channelId, string $messageId, string|Reply $message): array
    {
        return $this->request('PATCH', "/channels/{$channelId}/messages/{$messageId}", $this->message($message));
    }

    public function deleteMessage(string $channelId, string $messageId): void
    {
        $this->request('DELETE', "/channels/{$channelId}/messages/{$messageId}");
    }

    public function addRole(string $guildId, string $userId, string $roleId): void
    {
        $this->request('PUT', "/guilds/{$guildId}/members/{$userId}/roles/{$roleId}");
    }

    public function removeRole(string $guildId, string $userId, string $roleId): void
    {
        $this->request('DELETE', "/guilds/{$guildId}/members/{$userId}/roles/{$roleId}");
    }

    /**
     * @return array<string, mixed>
     */
    private function message(string|Reply $message): array
    {
        return (is_string($message) ? Reply::text($message) : $message)->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [];
    }
}
