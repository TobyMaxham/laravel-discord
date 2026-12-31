<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Webhook;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

final readonly class VerifyGatewaySignature
{
    private const int MAX_AGE = 300;

    public function __construct(private Repository $config)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->isValid($request), 401);

        return $next($request);
    }

    private function isValid(Request $request): bool
    {
        $secret = (string) $this->config->get('discord.webhook.secret');

        if ($secret === '') {
            return false;
        }

        $timestamp = (string) $request->header('X-Gateway-Timestamp');
        $expected = 'v1='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        return hash_equals($expected, (string) $request->header('X-Gateway-Signature'))
            && abs(Carbon::now()->getTimestamp() - (int) $timestamp) <= self::MAX_AGE;
    }
}
