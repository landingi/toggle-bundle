<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Functional;

use Predis\Client;
use Predis\Command\CommandInterface;

final class RecordingClient extends Client
{
    /** @var array<string, array<array-key, mixed>> */
    public array $argumentsByCommand = [];

    public function executeCommand(CommandInterface $command): mixed
    {
        $this->argumentsByCommand[$command->getId()] = $command->getArguments();

        return match ($command->getId()) {
            'HGETALL' => ['CACHED'],
            'HMSET', 'EXPIRE' => true,
        };
    }
}
