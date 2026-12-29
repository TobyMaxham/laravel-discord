# Laravel Discord

Discord-Bots mit Laravel: Slash-Commands, Buttons, Select-Menüs und Events als normale Klassen.

> **Wichtig:** Das Package braucht ein laufendes **discord-gateway**. Dieser Go-Dienst hält die Verbindung zu Discord
> und schickt Events signiert per HTTP an deine App. Geantwortet wird direkt an die Discord-API.
> Die Schnittstelle steht in [docs/gateway-protocol.md](docs/gateway-protocol.md).

## Voraussetzungen

- PHP 8.5 und Laravel 13
- ein laufendes discord-gateway mit API-Key und Webhook-Secret für deine App
- ein Queue-Worker
- ein Cache, den alle Webserver gemeinsam nutzen, z. B. Redis oder Datenbank

## Installation

```bash
composer require tobymaxham/laravel-discord
php artisan vendor:publish --tag=discord-config
```

In die `.env`:

```dotenv
DISCORD_GATEWAY_URL=https://gateway.example.com
DISCORD_GATEWAY_KEY=
DISCORD_WEBHOOK_URL=https://app.example.com/discord/webhook
DISCORD_WEBHOOK_SECRET=

DISCORD_BOT_NAME=main
DISCORD_BOT_TOKEN=
DISCORD_BOT_INTENTS=GUILDS,GUILD_MEMBERS
DISCORD_BOT_STATUS=online
DISCORD_BOT_ACTIVITY_TYPE=playing
DISCORD_BOT_ACTIVITY=/help

DISCORD_QUEUE_CONNECTION=redis
DISCORD_QUEUE=discord
DISCORD_QUEUE_TIMEOUT=60
DISCORD_CACHE_STORE=redis
```

Der Webhook kommt in `routes/web.php`. Session und CSRF-Schutz sind für die Route automatisch aus:

```php
use TobyMaxham\Discord\Facades\Discord;

Discord::webhook('/discord/webhook');
```

## Der erste Command

```bash
php artisan make:discord-command DailyCommand
```

```php
namespace App\Discord\Commands;

use TobyMaxham\Discord\Command;
use TobyMaxham\Discord\Commands\Option;
use TobyMaxham\Discord\Interactions\Interaction;
use TobyMaxham\Discord\Replies\Reply;

class DailyCommand extends Command
{
    protected string $description = 'Hol dir deine tägliche Belohnung';

    // Nur der Nutzer selbst sieht die Antwort.
    protected bool $ephemeral = true;

    public function options(): array
    {
        return [
            Option::integer('einsatz', 'Wie viel setzt du?')->min(1)->max(100),
        ];
    }

    public function handle(Interaction $interaction): Reply
    {
        $einsatz = $interaction->options->integer('einsatz', 1);

        return Reply::text("Hallo {$interaction->user->displayName()}, dein Einsatz: {$einsatz}");
    }
}
```

Handler gehören in den `boot()`-Teil eines Service Providers, z. B. `AppServiceProvider`. In einer Routen-Datei fehlen sie,
sobald `route:cache` aktiv ist:

```php
Discord::command('daily', DailyCommand::class);
```

Dann einmal anmelden:

```bash
php artisan discord:register --guild=300000000000000001   # zum Testen, nur auf diesem Server
php artisan discord:register                              # für alle Server
php artisan discord:connect                               # Bot am Gateway anmelden
php artisan discord:status                                # Status und wartende Events
```

`discord:connect` muss nach jeder Änderung an Handlern, Intents oder Presence wieder laufen, am besten beim Deployment.
`discord:register` ersetzt immer die komplette Liste der Commands.

## Handler

```php
Discord::command('shop', ShopCommand::class);
Discord::button('fish:*', FishButton::class);
Discord::select('shop:*', ShopSelect::class);
Discord::on('GUILD_MEMBER_ADD', WelcomeMember::class);

Discord::bot('main')->command('admin', AdminCommand::class);   // nur für einen Bot
```

Alle Klassen kommen aus dem Service-Container. Buttons und Menüs brauchen `handle(Interaction $interaction): Reply`,
Events `handle(Event $event): void`. Für Events muss der passende Intent gesetzt sein, für `GUILD_MEMBER_ADD` ist das
`GUILD_MEMBERS`.

### Subcommands

```php
public function options(): array
{
    return [
        Option::subcommand('list', 'Alles anzeigen'),
        Option::group('item', 'Einzelne Artikel', [
            Option::subcommand('buy', 'Artikel kaufen', [
                Option::string('name', 'Welcher?')->required(),
            ]),
        ]),
    ];
}
```

`$interaction->subcommandGroup()` und `$interaction->subcommand()` liefern die Namen. Die Optionen liegen immer direkt in
`$interaction->options`, egal wie tief sie verschachtelt sind. `$ephemeral` gilt für den ganzen Command, nicht für einzelne
Subcommands.

### Interaction

```php
$interaction->user->id;                 // IDs sind immer Strings
$interaction->guild?->id;
$interaction->channel?->name;
$interaction->options->user('wer');     // auch string, integer, number, boolean, channel, role, attachment
$interaction->wildcard();               // "7" bei fish:* und fish:7
$interaction->values();                 // Auswahl eines Menüs
$interaction->get('member.roles');      // Rohdaten
```

### Antworten

```php
Reply::text('Was möchtest du kaufen?')
    ->embed(Embed::make('Angel')->color('#5865F2')->field('Preis', '10'))
    ->buttons(Button::primary('Kaufen', 'buy:1'), Button::link('Hilfe', 'https://example.com'))
    ->select(SelectMenu::make('shop:1')->option('Angel', 'rod'));

Reply::raw(['content' => 'Alles, was Discord versteht']);
```

Pings sind immer aus, auch bei `Reply::raw()`. Wer sie braucht, schaltet sie gezielt ein:
`->allowMentions(['users' => [$userId]])`.

Bei Buttons und Menüs ändert die Antwort die vorhandene Nachricht. `->withoutComponents()` entfernt dabei die Buttons.
Ein dritter Parameter ändert das Verhalten:

```php
Discord::button('hilfe:*', HelpButton::class, AckMode::DeferEphemeral);  // neue Nachricht, nur für den Nutzer
Discord::button('schnell:*', FastButton::class, AckMode::None);          // Antwort ohne Queue
```

- Mit `AckMode::None` hat der Handler **3 Sekunden**. Er läuft nach der HTTP-Antwort im Webprozess, dafür braucht es z. B.
  PHP-FPM. `Reply::ephemeral()` wirkt nur in diesem Modus.
- `*` passt überall in der `custom_id`. Mit einem anderen Modus als dem Standard darf es aber nur am Ende stehen, mehr kann
  das Gateway nicht. `discord:connect` meldet das.

Wirft ein Handler eine Exception, wird sie gemeldet und der Nutzer sieht `DISCORD_ERROR_MESSAGE`. Dieselbe Meldung kommt,
wenn der Worker einen Job wegen Timeout abbricht.

## Selbst etwas senden

```php
$discord = Discord::client();   // oder Discord::client('main')

$discord->sendMessage($channelId, 'Hallo');
$discord->editMessage($channelId, $messageId, Reply::text('Neu'));
$discord->deleteMessage($channelId, $messageId);
$discord->addRole($guildId, $userId, $roleId);
$discord->removeRole($guildId, $userId, $roleId);
$discord->request('GET', "/guilds/{$guildId}");
```

Bei Verbindungsfehlern, 5xx und 429 wird der Aufruf wiederholt, `Retry-After` wird beachtet. Danach kommt eine
`RequestException`.

## Queue-Worker

Die Jobs laufen mit nur einem Versuch, damit deine Logik nicht doppelt ausgeführt wird. `retry_after` der
Queue-Connection muss größer sein als `DISCORD_QUEUE_TIMEOUT`.

```ini
[program:discord-worker]
command=php /var/www/app/artisan queue:work redis --queue=discord --sleep=0.1 --max-time=3600
process_name=%(program_name)s_%(process_num)02d
numprocs=2
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=70
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/app/storage/logs/discord-worker.log
```

Nach jedem Deployment `php artisan queue:restart` ausführen.

## Testen

`Discord::fake()` schickt nichts an Discord und führt deine Handler direkt aus:

```php
$discord = Discord::fake();

$discord->runCommand('shop item buy', ['name' => 'rod'])->assertReplied('Gekauft!');
$discord->pressButton('fish:7')->assertReplied(fn (array $message) => $message['content'] === 'Platsch');
$discord->choose('shop:1', ['rod'])->assertReplied();
$discord->receive('GUILD_MEMBER_ADD', ['user' => ['id' => '500000000000000001']]);

$discord->assertMessageSent('400000000000000001', 'Willkommen!');
$discord->assertRequested('PUT', '/guilds/1/members/2/roles/3');
```

Weitere Prüfungen: `assertNotReplied()` und `assertNothingSent()`.

## Sicherheit

- Ohne `DISCORD_WEBHOOK_SECRET` lehnt der Webhook alles mit 401 ab.
- Jobs liegen verschlüsselt in der Queue, weil sie das Interaction-Token enthalten.
- Werkzeuge wie Telescope zeichnen ausgehende Requests samt URL auf. Bei Antworten auf Interaktionen steht dort das
  Interaction-Token, es gilt 15 Minuten. Nimm `discord.com` dort am besten aus.

## Noch nicht enthalten

Modals und Autocomplete.

## Entwicklung

```bash
composer install
composer lint
composer analyse
composer test
```

## Lizenz

[MIT](LICENSE)
