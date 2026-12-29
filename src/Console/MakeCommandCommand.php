<?php

declare(strict_types=1);

namespace TobyMaxham\Discord\Console;

use Illuminate\Console\GeneratorCommand;

final class MakeCommandCommand extends GeneratorCommand
{
    protected $name = 'make:discord-command';

    protected $description = 'Create a new Discord slash command class';

    protected $type = 'Discord command';

    protected function getStub(): string
    {
        return __DIR__.'/stubs/discord-command.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Discord\Commands';
    }
}
