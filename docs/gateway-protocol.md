# Protocol

This file describes everything an app (e.g. the `laravel-discord` package) needs to know.

## Managing bots

Each app has its own API key and only sees its own bots. The key is sent in the header
`Authorization: Bearer dgw_…`.

| Request | Purpose |
|---|---|
| `GET /v1/bots` | all bots of the app |
| `GET /v1/bots/{key}` | one bot with its status |
| `PUT /v1/bots/{key}` | create or fully replace |
| `DELETE /v1/bots/{key}` | disconnect and delete |
| `GET /healthz` | health check, no key required |

`{key}` is a freely chosen name within the app, e.g. `main`.

```json
{
  "token": "…",
  "webhook_url": "https://app.example.com/discord/webhook",
  "enabled": true,
  "intents": ["GUILDS", "GUILD_MEMBERS"],
  "events": ["INTERACTION_CREATE", "GUILD_MEMBER_ADD"],
  "presence": { "status": "online", "activity": { "type": "playing", "name": "/help" } },
  "ack": [
    { "match": "command:profile", "mode": "defer_ephemeral" },
    { "match": "component:open:*", "mode": "none" }
  ]
}
```

- `token` is only required the first time and is never returned.
- All other fields are replaced. If a field is missing, its default applies: `enabled: true`, `intents: ["GUILDS"]`,
  `events: ["INTERACTION_CREATE"]`, `presence.status: "online"`, `ack: []`.
- `intents` determines what Discord sends, `events` determines which of that reaches the app. `["*"]` means everything.
- `status`: `online`, `idle`, `dnd`, `invisible`.
- `activity.type`: `playing`, `streaming` (with `url`), `listening`, `watching`, `custom`, `competing`.
- The bot only reconnects if the token or the intents have changed.

Successful responses from `/v1/bots` are always wrapped in `data`: a single bot for `GET /v1/bots/{key}` and `PUT` (`201`
on creation, otherwise `200`), a list for `GET /v1/bots`. `DELETE` responds with `204` and no content.

```json
{
  "data": {
    "key": "main",
    "discord_id": "100000000000000001",
    "state": "failed",
    "state_reason": "invalid_token",
    "state_since": "2026-12-29T17:53:52.74Z",
    "pending_events": 0,
    "enabled": true,
    "webhook_url": "https://app.example.com/discord/webhook",
    "intents": ["GUILDS"],
    "events": ["INTERACTION_CREATE"],
    "presence": { "status": "online" },
    "ack": []
  }
}
```

- `state_reason` is omitted if there is no reason.
- `state_since` is the time of the last status change in UTC.
- `pending_events` is the number of events not yet delivered to the app.

Errors are returned as `{"message": "…"}`: `400` invalid JSON, `401` wrong key, `404` unknown bot,
`409` the Discord bot is already registered, `422` invalid value.

### Status

| `state` | Meaning |
|---|---|
| `connecting` | establishing the first connection |
| `online` | connected |
| `reconnecting` | connection lost, being restored |
| `stopped` | disabled, or the gateway was shut down |
| `failed` | Discord rejects the bot, see `state_reason` |

For `failed`, `state_reason` contains `invalid_token`, `disallowed_intents` (not enabled in the Discord portal),
`invalid_intents`, `invalid_api_version` or `sharding_required`. A new `PUT` starts the next attempt.

## Receiving events

The gateway sends each event to `webhook_url` via `POST`:

```json
{
  "version": 1,
  "id": "b959a6272db63d89294afc83dd3d4f13",
  "type": "INTERACTION_CREATE",
  "bot": { "key": "main", "id": "100000000000000001" },
  "sequence": 42,
  "received_at": "2026-12-29T17:53:52.74Z",
  "ack": { "mode": "defer", "ok": true },
  "data": { }
}
```

`data` is the unmodified `d` from Discord's gateway event. `ack` is only present for interactions.

The app must **respond with 2xx immediately** and hand the work off to a queue. The response body is ignored.

- **Retries:** Any other response and any error (10 s timeout) is retried, with up to 60 s between attempts,
  or up to 5 s for interactions.
- **At least once:** An event may arrive more than once. Its `id` stays the same; the app must discard duplicates.
- **Order:** not guaranteed. If you need it, use `sequence`.
- **Expiry:** interactions after 14 minutes, with `ack.mode: none` after 3 seconds, everything else after `DGW_EVENT_MAX_AGE`.

Status changes arrive as `GATEWAY_STATUS` with `{"state": "…", "reason": "…"}`, regardless of `events`.

### Verifying the signature

`X-Gateway-Signature` is `v1=` + HMAC-SHA256 over `<X-Gateway-Timestamp>.<Body>` using the app's webhook secret.

```php
$timestamp = (string) $request->header('X-Gateway-Timestamp');
$expected = 'v1='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

abort_unless(
    hash_equals($expected, (string) $request->header('X-Gateway-Signature'))
        && abs(time() - (int) $timestamp) <= 300,
    401,
);
```

## Responding to interactions

The app responds directly to Discord, not through the gateway. What it calls depends on `ack.mode`:

| `mode` | Discord shows | The app calls |
|---|---|---|
| `defer` (default for commands and modals) | "is thinking…", for everyone | `PATCH /webhooks/{application_id}/{token}/messages/@original` |
| `defer_ephemeral` | "is thinking…", only for the user | the same |
| `update` (default for buttons and menus) | nothing | the same, edits the existing message |
| `none` | nothing | `POST /interactions/{id}/{token}/callback` within 3 s |

- `none` is required to open a **modal**. **Autocomplete** always arrives with `none`.
- Whether a response is only visible to the user is fixed at acknowledgement and cannot be changed afterwards.
- With `mode: none`, `ack.ok` is always `true`, because the gateway does not acknowledge anything in that case.
- If `ack.ok` is `false`, Discord rejected the acknowledgement or was unreachable. In that case, a response usually no longer gets through.
- `match` has the form `command:<name>`, `component:<custom_id>` or `modal:<custom_id>`, with `*` allowed at the end.
  The first matching rule applies.
