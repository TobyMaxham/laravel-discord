<?php

declare(strict_types=1);

namespace TobyMaxham\Discord;

use Illuminate\Contracts\Container\Container;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use TobyMaxham\Discord\Bots\BotRegistrar;
use TobyMaxham\Discord\Bots\BotRepository;
use TobyMaxham\Discord\Bots\HandlerRegistry;
use TobyMaxham\Discord\Bots\RegistersHandlers;
use TobyMaxham\Discord\Bots\Registration;
use TobyMaxham\Discord\Enums\AckMode;
use TobyMaxham\Discord\Enums\HandlerType;
use TobyMaxham\Discord\Exceptions\ConfigurationException;
use TobyMaxham\Discord\Http\DiscordApi;
use TobyMaxham\Discord\Http\DiscordClient;
use TobyMaxham\Discord\Webhook\VerifyGatewaySignature;
use TobyMaxham\Discord\Webhook\WebhookController;

class DiscordManager
{
    use RegistersHandlers;

    public function __construct(
        protected readonly Container $container,
        protected readonly HandlerRegistry $registry,
        protected readonly BotRepository $bots,
    ) {
    }

    public function webhook(string $path): Route
    {
        // Without the "web" group there is no session and no CSRF check, even in routes/web.php.
        return $this->container->make(Router::class)
            ->post($path, WebhookController::class)
            ->middleware(VerifyGatewaySignature::class)
            ->withoutMiddleware('web');
    }

    /**
     * Registers handlers for a single bot only.
     */
    public function bot(string $name): BotRegistrar
    {
        if (! $this->bots->has($name)) {
            throw ConfigurationException::unknownBot($name);
        }

        return new BotRegistrar($this->registry, $name);
    }

    /**
     * Without a name the first configured bot is used.
     */
    public function client(?string $bot = null): DiscordClient
    {
        return new DiscordClient($this->container->make(DiscordApi::class), $this->bots->get($bot)->token());
    }

    /**
     * @param  class-string  $handler
     */
    protected function register(HandlerType $type, string $pattern, string $handler, ?AckMode $ack = null): void
    {
        $this->registry->add(new Registration($type, $pattern, $handler, $ack));
    }
}
