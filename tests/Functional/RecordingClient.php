<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Functional;

use Predis\Client;
use Predis\Command\CommandInterface;

final class RecordingClient extends Client
{
    /** @var list<CommandInterface> */
    public array $commands = [];

    public function executeCommand(CommandInterface $command): mixed
    {
        $this->commands[] = $command;

        return match ($command->getId()) {
            'HGETALL' => ['CACHED'],
            'HMSET', 'EXPIRE' => true,
        };
    }
}
