<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Webhook;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use TobyMaxham\Discord\Event;

final readonly class WebhookController
{
    public function __invoke(Request $request, EventReceiver $receiver): Response
    {
        $payload = json_decode($request->getContent(), true, flags: JSON_BIGINT_AS_STRING);

        abort_unless(isset($payload['id'], $payload['type'], $payload['bot']['key']), 422);

        $receiver->receive(Event::fromArray($payload));

        return new Response('', 202);
    }
}
