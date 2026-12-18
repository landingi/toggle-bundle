<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Unit;

use Landingi\ToggleBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    private const array DBAL = ['dbal' => ['connection_name' => 'mysql']];

    public function testDisabledCacheNeedsNeitherTtlNorRedis(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [
            self::DBAL + ['cache' => ['enabled' => false]],
        ]);

        self::assertSame(['enabled' => false], $config['cache']);
    }

    public function testRedisDefaultsAreAppliedWhenEnablingCacheAcrossFiles(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [
            self::DBAL + ['cache' => ['enabled' => false, 'ttl' => 60]],
            ['cache' => ['enabled' => true]],
            ['cache' => ['redis_connection' => ['host' => 'redis']]],
        ]);

        self::assertSame(60, $config['cache']['ttl']);
        self::assertEquals(['host' => 'redis', 'schema' => 'tcp', 'port' => 6379], $config['cache']['redis_connection']);
    }

    public function testDisablingCacheInAnOverrideRemovesRequirements(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [
            self::DBAL + ['cache' => ['enabled' => true]],
            ['cache' => ['enabled' => false]],
        ]);

        self::assertFalse($config['cache']['enabled']);
    }

    public function testOverrideCannotUseBooleanShorthand(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [
            self::DBAL + ['cache' => ['enabled' => false]],
            ['cache' => true],
        ]);
    }

    /** @param array<string, mixed> $config */
    #[DataProvider('invalidConfigurations')]
    public function testRejectsInvalidConfiguration(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [self::DBAL + $config]);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidConfigurations(): iterable
    {
        $enabled = ['enabled' => true, 'ttl' => 60];

        yield 'missing cache' => [[]];
        yield 'boolean shorthand' => [['cache' => false]];
        yield 'missing enabled' => [['cache' => ['ttl' => 60]]];
        yield 'null enabled' => [['cache' => ['enabled' => null, 'ttl' => 60, 'redis_connection' => ['host' => 'redis']]]];
        yield 'invalid enabled' => [['cache' => ['enabled' => 'false']]];
        yield 'missing ttl' => [['cache' => ['enabled' => true, 'redis_connection' => ['host' => 'redis']]]];
        yield 'invalid disabled ttl' => [['cache' => ['enabled' => false, 'ttl' => '60']]];
        yield 'invalid enabled ttl' => [['cache' => [
            'enabled' => true, 'ttl' => 1.5, 'redis_connection' => ['host' => 'redis'],
        ]]];
        yield 'missing redis' => [['cache' => $enabled]];
        yield 'missing host' => [['cache' => $enabled + ['redis_connection' => ['port' => 6379]]]];
        yield 'empty host' => [['cache' => $enabled + ['redis_connection' => ['host' => '']]]];
        yield 'invalid host' => [['cache' => $enabled + ['redis_connection' => ['host' => 42]]]];
        yield 'invalid schema' => [['cache' => $enabled + ['redis_connection' => ['host' => 'redis', 'schema' => 1]]]];
        yield 'invalid port' => [['cache' => $enabled + ['redis_connection' => ['host' => 'redis', 'port' => '6379']]]];
    }
}
