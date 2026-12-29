# Protokoll

Diese Datei beschreibt alles, was eine App (z. B. das Package `laravel-discord`) wissen muss.

## Bots verwalten

Jede App hat einen eigenen API-Key und sieht nur ihre eigenen Bots. Der Key steht im Header
`Authorization: Bearer dgw_…`.

| Request | Zweck |
|---|---|
| `GET /v1/bots` | alle Bots der App |
| `GET /v1/bots/{key}` | ein Bot mit Status |
| `PUT /v1/bots/{key}` | anlegen oder vollständig ersetzen |
| `DELETE /v1/bots/{key}` | abmelden und löschen |
| `GET /healthz` | Healthcheck, ohne Key |

`{key}` ist ein frei gewählter Name innerhalb der App, z. B. `main`.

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

- `token` ist nur beim ersten Mal Pflicht und wird nie zurückgegeben.
- Alle anderen Felder werden ersetzt. Fehlt ein Feld, gilt der Standard: `enabled: true`, `intents: ["GUILDS"]`,
  `events: ["INTERACTION_CREATE"]`, `presence.status: "online"`, `ack: []`.
- `intents` entscheidet, was Discord schickt, `events` entscheidet, was davon bei der App ankommt. `["*"]` steht für alles.
- `status`: `online`, `idle`, `dnd`, `invisible`.
- `activity.type`: `playing`, `streaming` (mit `url`), `listening`, `watching`, `custom`, `competing`.
- Neu verbunden wird nur bei geändertem Token oder geänderten Intents.

Erfolgreiche Antworten von `/v1/bots` stehen immer in `data`: ein Bot bei `GET /v1/bots/{key}` und `PUT` (`201` beim
Anlegen, sonst `200`), eine Liste bei `GET /v1/bots`. `DELETE` antwortet mit `204` ohne Inhalt.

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

- `state_reason` fehlt, wenn es keinen Grund gibt.
- `state_since` ist der Zeitpunkt der letzten Statusänderung in UTC.
- `pending_events` ist die Zahl der Events, die noch nicht an die App zugestellt sind.

Fehler kommen als `{"message": "…"}`: `400` ungültiges JSON, `401` falscher Key, `404` unbekannter Bot,
`409` der Discord-Bot ist schon registriert, `422` ungültiger Wert.

### Status

| `state` | Bedeutung |
|---|---|
| `connecting` | erste Verbindung wird aufgebaut |
| `online` | verbunden |
| `reconnecting` | Verbindung verloren, wird wiederhergestellt |
| `stopped` | deaktiviert oder Gateway beendet |
| `failed` | Discord lehnt den Bot ab, siehe `state_reason` |

Bei `failed` steht in `state_reason`: `invalid_token`, `disallowed_intents` (im Discord-Portal nicht freigeschaltet),
`invalid_intents`, `invalid_api_version` oder `sharding_required`. Ein neues `PUT` startet den nächsten Versuch.

## Events empfangen

Das Gateway schickt jedes Event per `POST` an `webhook_url`:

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

`data` ist das unveränderte `d` aus Discords Gateway-Event. `ack` gibt es nur bei Interaktionen.

Die App muss **sofort mit 2xx antworten** und die Arbeit in eine Queue geben. Der Inhalt der Antwort wird ignoriert.

- **Wiederholung:** Jede andere Antwort und jeder Fehler (Timeout 10 s) wird wiederholt, mit bis zu 60 s Abstand,
  bei Interaktionen bis zu 5 s.
- **Mindestens einmal:** Ein Event kann doppelt kommen. `id` bleibt dabei gleich, die App muss Duplikate verwerfen.
- **Reihenfolge:** nicht garantiert. Wer sie braucht, nutzt `sequence`.
- **Verfall:** Interaktionen nach 14 Minuten, mit `ack.mode: none` nach 3 Sekunden, alles andere nach `DGW_EVENT_MAX_AGE`.

Statusänderungen kommen als `GATEWAY_STATUS` mit `{"state": "…", "reason": "…"}`, unabhängig von `events`.

### Signatur prüfen

`X-Gateway-Signature` ist `v1=` + HMAC-SHA256 über `<X-Gateway-Timestamp>.<Body>` mit dem Webhook-Secret der App.

```php
$timestamp = (string) $request->header('X-Gateway-Timestamp');
$expected = 'v1='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

abort_unless(
    hash_equals($expected, (string) $request->header('X-Gateway-Signature'))
        && abs(time() - (int) $timestamp) <= 300,
    401,
);
```

## Auf Interaktionen antworten

Die App antwortet direkt an Discord, nicht über das Gateway. Was sie aufruft, hängt von `ack.mode` ab:

| `mode` | Discord zeigt | Die App ruft auf |
|---|---|---|
| `defer` (Standard für Commands und Modals) | „denkt nach …“, für alle | `PATCH /webhooks/{application_id}/{token}/messages/@original` |
| `defer_ephemeral` | „denkt nach …“, nur für den Nutzer | dasselbe |
| `update` (Standard für Buttons und Menüs) | nichts | dasselbe, ändert die vorhandene Nachricht |
| `none` | nichts | innerhalb von 3 s `POST /interactions/{id}/{token}/callback` |

- `none` ist nötig, um ein **Modal** zu öffnen. **Autocomplete** kommt immer mit `none`.
- Ob eine Antwort nur für den Nutzer sichtbar ist, steht schon mit der Bestätigung fest und lässt sich danach nicht ändern.
- Ist `ack.ok` `false`, hat Discord die Bestätigung abgelehnt oder war nicht erreichbar. Eine Antwort kommt dann meist nicht mehr an.
- `match` hat die Form `command:<name>`, `component:<custom_id>` oder `modal:<custom_id>`, am Ende ist `*` erlaubt.
  Die erste passende Regel gilt.
