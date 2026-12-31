[![Laravel Discord][laravel-discord-image]][laravel-discord-edit-link]

[![Latest Version on Packagist](https://img.shields.io/packagist/v/tobymaxham/laravel-discord.svg?style=flat-square)](https://packagist.org/packages/tobymaxham/laravel-discord)
[![Tests](https://img.shields.io/github/actions/workflow/status/TobyMaxham/laravel-discord/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/TobyMaxham/laravel-discord/actions/workflows/tests.yml)
[![MIT Licensed](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/tobymaxham/laravel-discord.svg?style=flat-square)](https://packagist.org/packages/tobymaxham/laravel-discord)
[![Support me on Patreon](https://img.shields.io/endpoint.svg?url=https%3A%2F%2Fshieldsio-patreon.vercel.app%2Fapi%3Fusername%3DTobymaxham%26type%3Dpatrons&style=flat)](https://patreon.com/Tobymaxham)


Discord bots with Laravel: slash commands, buttons, select menus and events as plain classes.

> **Important:** This package needs a running **discord-gateway**. This Go service holds the connection to Discord
> and sends signed events to your app over HTTP. Replies go directly to the Discord API.
> The interface is described in [docs/gateway-protocol.md](docs/gateway-protocol.md).


## Requirements

- PHP 8.5 and Laravel 13
- a running discord-gateway with an API key and webhook secret for your app
- a queue worker
- a cache shared by all web servers, e.g. Redis or database


## Installation

```bash
composer require tobymaxham/laravel-discord
php artisan vendor:publish --tag=discord-config
```

In your `.env`:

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

The webhook goes into `routes/web.php`. Session and CSRF protection are disabled for the route automatically:

```php
use TobyMaxham\Discord\Facades\Discord;

Discord::webhook('/discord/webhook');
```


## Your first command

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
    protected string $description = 'Claim your daily reward';

    // Only the user can see the reply.
    protected bool $ephemeral = true;

    public function options(): array
    {
        return [
            Option::integer('bet', 'How much do you want to bet?')->min(1)->max(100),
        ];
    }

    public function handle(Interaction $interaction): Reply
    {
        $bet = $interaction->options->integer('bet', 1);

        return Reply::text("Hello {$interaction->user->displayName()}, your bet: {$bet}");
    }
}
```

Register handlers in the `boot()` method of a service provider, e.g. `AppServiceProvider`. In a routes file they go missing
as soon as `route:cache` is active:

```php
Discord::command('daily', DailyCommand::class);
```

Then register everything once:

```bash
php artisan discord:register --guild=300000000000000001   # for testing, on this server only
php artisan discord:register                              # for all servers
php artisan discord:connect                               # register the bot with the gateway
php artisan discord:status                                # status and pending events
```

Run `discord:connect` again after every change to handlers, intents or presence, ideally during deployment.
`discord:register` always replaces the complete list of commands.


## Handlers

```php
Discord::command('shop', ShopCommand::class);
Discord::button('fish:*', FishButton::class);
Discord::select('shop:*', ShopSelect::class);
Discord::on('GUILD_MEMBER_ADD', WelcomeMember::class);

Discord::bot('main')->command('admin', AdminCommand::class);   // for one bot only
```

All classes are resolved from the service container. Buttons and menus need `handle(Interaction $interaction): Reply`,
events need `handle(Event $event): void`. Events require the matching intent to be set; for `GUILD_MEMBER_ADD` that is
`GUILD_MEMBERS`.


### Subcommands

```php
public function options(): array
{
    return [
        Option::subcommand('list', 'Show everything'),
        Option::group('item', 'Individual items', [
            Option::subcommand('buy', 'Buy an item', [
                Option::string('name', 'Which one?')->required(),
            ]),
        ]),
    ];
}
```

`$interaction->subcommandGroup()` and `$interaction->subcommand()` return the names. The options are always directly in
`$interaction->options`, no matter how deeply they are nested. `$ephemeral` applies to the whole command, not to individual
subcommands.


### Interaction

```php
$interaction->user->id;                 // IDs are always strings
$interaction->guild?->id;
$interaction->channel?->name;
$interaction->options->user('who');     // also string, integer, number, boolean, channel, role, attachment
$interaction->wildcard();               // "7" for fish:* and fish:7
$interaction->values();                 // selected values of a menu
$interaction->get('member.roles');      // raw data
```


### Replies

```php
Reply::text('What would you like to buy?')
    ->embed(Embed::make('Fishing rod')->color('#5865F2')->field('Price', '10'))
    ->buttons(Button::primary('Buy', 'buy:1'), Button::link('Help', 'https://example.com'))
    ->select(SelectMenu::make('shop:1')->option('Fishing rod', 'rod'));

Reply::raw(['content' => 'Anything Discord understands']);
```

Pings are always off, even with `Reply::raw()`. If you need them, enable them explicitly:
`->allowMentions(['users' => [$userId]])`.

For buttons and menus, the reply edits the existing message. `->withoutComponents()` removes the buttons in the process.
A third parameter changes this behavior:

```php
Discord::button('help:*', HelpButton::class, AckMode::DeferEphemeral);  // new message, only visible to the user
Discord::button('fast:*', FastButton::class, AckMode::None);            // reply without the queue
```

- With `AckMode::None` the handler has **3 seconds**. It runs in the web process after the HTTP response, which requires
  e.g. PHP-FPM. `Reply::ephemeral()` only works in this mode.
- `*` matches anywhere in the `custom_id`. With any mode other than the default, however, it may only appear at the end,
  because that is all the gateway supports. `discord:connect` reports violations.

If a handler throws an exception, it is reported and the user sees `DISCORD_ERROR_MESSAGE`. The same message appears
when the worker aborts a job because of a timeout.


## Sending messages yourself

```php
$discord = Discord::client();   // or Discord::client('main')

$discord->sendMessage($channelId, 'Hello');
$discord->editMessage($channelId, $messageId, Reply::text('New'));
$discord->deleteMessage($channelId, $messageId);
$discord->addRole($guildId, $userId, $roleId);
$discord->removeRole($guildId, $userId, $roleId);
$discord->request('GET', "/guilds/{$guildId}");
```

Calls are retried on connection errors, 5xx and 429, and `Retry-After` is respected. After that, a `RequestException`
is thrown.


## Queue worker

Jobs run with a single attempt so that your logic is not executed twice. The queue connection's `retry_after` must be
greater than `DISCORD_QUEUE_TIMEOUT`.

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

Run `php artisan queue:restart` after every deployment.


## Not included yet

Modals and autocomplete.


## Testing

`Discord::fake()` sends nothing to Discord and runs your handlers directly:

```php
$discord = Discord::fake();

$discord->runCommand('shop item buy', ['name' => 'rod'])->assertReplied('Purchased!');
$discord->pressButton('fish:7')->assertReplied(fn (array $message) => $message['content'] === 'Splash');
$discord->choose('shop:1', ['rod'])->assertReplied();
$discord->receive('GUILD_MEMBER_ADD', ['user' => ['id' => '500000000000000001']]);

$discord->assertMessageSent('400000000000000001', 'Welcome!');
$discord->assertRequested('PUT', '/guilds/1/members/2/roles/3');
```

Further assertions: `assertNotReplied()` and `assertNothingSent()`.


## Security

- Without `DISCORD_WEBHOOK_SECRET`, the webhook rejects everything with a 401.
- Jobs are encrypted in the queue because they contain the interaction token.
- Tools like Telescope record outgoing requests including their URL. For replies to interactions, that URL contains the
  interaction token, which is valid for 15 minutes. It is best to exclude `discord.com` there.


## Support Policy

| Version | Support |
|---|---|
| Current major version | new features, bug fixes and security fixes |
| Previous major version | security fixes only, for up to 2 years after the release of the current major version |
| Older versions | none, please upgrade |

Only PHP and Laravel versions in active support upstream are supported, currently PHP 8.5 and Laravel 13. A version that
leaves active support is dropped in the next minor release, and the [changelog](CHANGELOG.md) says so.

See [SECURITY.md](SECURITY.md) for how to report a vulnerability.


## Development

```bash
composer install
composer lint
composer analyse
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.


## Security Vulnerabilities

Please see [SECURITY.md](SECURITY.md) for how to report a security vulnerability. Do not use the public issue tracker.


## Support me

[![ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/Z8Z4NZKU)<br>
[![Support me on Patreon](https://img.shields.io/endpoint.svg?url=https%3A%2F%2Fshieldsio-patreon.vercel.app%2Fapi%3Fusername%3DTobymaxham%26type%3Dpatrons&style=flat)](https://patreon.com/Tobymaxham)


## Credits

- [TobyMaxham](https://github.com/TobyMaxham)
- [All Contributors](../../contributors)


## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.


[laravel-discord-image]: https://socialify.git.ci/TobyMaxham/laravel-discord/image?description=1&font=Raleway&issues=1&language=1&owner=1&pattern=Charlie%20Brown&pulls=1&stargazers=1&theme=Light
[laravel-discord-edit-link]: https://socialify.git.ci/TobyMaxham/laravel-discord?description=1&font=Raleway&issues=1&language=1&owner=1&pattern=Charlie%20Brown&pulls=1&stargazers=1&theme=Light
