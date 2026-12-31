<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Bots;

final readonly class Pattern
{
    public function __construct(public string $value)
    {
    }

    /**
     * Returns the wildcard values or null if the subject does not match.
     *
     * @return list<string>|null
     */
    public function match(string $subject): ?array
    {
        $parts = array_map(fn (string $part) => preg_quote($part, '#'), explode('*', $this->value));
        $last = array_pop($parts);

        // Only the last wildcard is greedy: "fish:*:*" on "fish:1:a:b" gives "1" and "a:b".
        $regex = $parts === [] ? $last : implode('(.*?)', $parts).'(.*)'.$last;

        if (! preg_match('#\A'.$regex.'\z#s', $subject, $matches)) {
            return null;
        }

        return array_values(array_slice($matches, 1));
    }

    public function hasWildcard(): bool
    {
        return str_contains($this->value, '*');
    }

    /**
     * The gateway only knows a single wildcard at the end.
     */
    public function isSupportedByGateway(): bool
    {
        return ! str_contains(substr($this->value, 0, -1), '*');
    }

    public function prefix(): string
    {
        return explode('*', $this->value)[0];
    }

    public function compare(self $other): int
    {
        return [$this->hasWildcard(), -strlen($this->prefix()), -strlen($this->value)]
            <=> [$other->hasWildcard(), -strlen($other->prefix()), -strlen($other->value)];
    }
}
