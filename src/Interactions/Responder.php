<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Interactions;

use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Exceptions\RequestException;
use TobyMaxham\Discord\Http\DiscordApi;
use TobyMaxham\Discord\Replies\Reply;

final readonly class Responder
{
    private const int CALLBACK_MESSAGE = 4;

    private const int ALREADY_ACKNOWLEDGED = 40060;

    // Leaves room for the error message within the job timeout.
    private const float BUDGET = 20;

    private const float CALLBACK_BUDGET = 2.5;

    public function __construct(private DiscordApi $api)
    {
    }

    public function reply(Interaction $interaction, Reply $reply): void
    {
        if ($interaction->ackMode === AckMode::None) {
            $this->callback($interaction, self::CALLBACK_MESSAGE, $reply->toArray());

            return;
        }

        $data = $reply->toArray();

        // The visibility was fixed with the acknowledgement.
        if (isset($data['flags'])) {
            $data['flags'] &= ~Reply::EPHEMERAL;

            if ($data['flags'] === 0) {
                unset($data['flags']);
            }
        }

        $this->api->request('PATCH', $this->webhookPath($interaction).'/messages/@original', $data, budget: self::BUDGET);
    }

    public function error(Interaction $interaction, string $message): void
    {
        $reply = Reply::text($message)->ephemeral();

        // Editing the original would replace the message with the button for everyone.
        if ($interaction->ackMode === AckMode::Update) {
            $this->api->request('POST', $this->webhookPath($interaction), $reply->toArray(), budget: self::BUDGET);

            return;
        }

        $this->reply($interaction, $reply);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function callback(Interaction $interaction, int $type, array $data): void
    {
        try {
            $this->api->request(
                'POST',
                "/interactions/{$interaction->id}/{$interaction->token()}/callback",
                ['type' => $type, 'data' => $data],
                budget: self::CALLBACK_BUDGET,
            );
        } catch (RequestException $e) {
            // An earlier attempt got through, only its response was lost.
            if ($e->discordCode !== self::ALREADY_ACKNOWLEDGED) {
                throw $e;
            }
        }
    }

    private function webhookPath(Interaction $interaction): string
    {
        return "/webhooks/{$interaction->applicationId}/{$interaction->token()}";
    }
}
