<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Functional;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Landingi\ToggleBundle\AccessVoter;
use Landingi\ToggleBundle\LandingiToggleBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Uid\Uuid;

final class ContainerTest extends TestCase
{
    /** @param array<string, mixed> $settings */
    #[DataProvider('disabledSettings')]
    public function testDisabledCacheReadsFromTheConfiguredDatabase(array $settings): void
    {
        $container = $this->createContainer();
        $container->loadFromExtension('landingi_toggle', ['dbal' => ['connection_name' => 'previous']]);
        $container->loadFromExtension('landingi_toggle', [
            'dbal' => ['connection_name' => 'mysql'],
            'cache' => ['enabled' => false] + $settings,
        ]);
        $container->compile();

        $connection = $container->get('doctrine.dbal.mysql_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $uuid = (string) Uuid::v4();
        FeatureDatabase::createSchema($connection);
        $connection->executeStatement('INSERT INTO accounts VALUES (1, ?, NULL, NULL)', [$uuid]);
        $connection->executeStatement("INSERT INTO accounts_features VALUES (1, 'DB')");

        $voter = $container->get(AccessVoter::class);
        self::assertInstanceOf(AccessVoter::class, $voter);
        self::assertTrue($voter->vote($uuid, 'DB'));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function disabledSettings(): iterable
    {
        yield 'minimal' => [[]];
        yield 'ttl only' => [['ttl' => 60]];
        yield 'redis only' => [['redis_connection' => ['port' => 6380]]];
        yield 'both' => [['ttl' => 60, 'redis_connection' => ['host' => 'unused']]];
    }

    public function testEnabledCacheUsesPredisAndExpiresTheFeatureList(): void
    {
        $container = $this->createContainer();
        $container->loadFromExtension('landingi_toggle', [
            'dbal' => ['connection_name' => 'mysql'],
            'cache' => [
                'enabled' => true,
                'ttl' => 60,
                'redis_connection' => ['schema' => 'tls', 'host' => 'redis.example', 'port' => 6380],
            ],
        ]);
        $container->loadFromExtension('landingi_toggle', ['cache' => ['ttl' => 120]]);
        $container->addCompilerPass(new class() implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->getDefinition('landingi_toggle.redis.client')->setClass(RecordingClient::class)->setPublic(true);
            }
        });
        $container->compile();

        $client = $container->get('landingi_toggle.redis.client');
        self::assertInstanceOf(RecordingClient::class, $client);
        $parameters = $client->getConnection()->getParameters();
        self::assertSame('tls', $parameters->scheme);
        self::assertSame('redis.example', $parameters->host);
        self::assertSame(6380, $parameters->port);

        $uuid = (string) Uuid::v4();
        $voter = $container->get(AccessVoter::class);
        self::assertInstanceOf(AccessVoter::class, $voter);
        self::assertTrue($voter->vote($uuid, 'CACHED'));
        self::assertSame('EXPIRE', $client->commands[2]->getId());
        self::assertSame(['ff_list_' . $uuid, 120], $client->commands[2]->getArguments());
    }

    private function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $bundle = new LandingiToggleBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $container->registerExtension($extension);
        $bundle->build($container);
        $container->register('doctrine.dbal.mysql_connection', Connection::class)
            ->setFactory([DriverManager::class, 'getConnection'])
            ->setArguments([['driver' => 'pdo_sqlite', 'memory' => true]])
            ->setPublic(true);

        return $container;
    }
}
