<?php
declare(strict_types=1);

namespace Landingi\ToggleBundle\DependencyInjection;

use Landingi\ToggleBundle\FeatureFlagsCollectionFactory;
use Landingi\ToggleBundle\FeatureFlagsSource\CachingSource;
use Landingi\ToggleBundle\FeatureFlagsSource\DbSource;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\DependencyInjection\ConfigurableExtension;

final class LandingiToggleExtension extends ConfigurableExtension
{
    /** @param array<string, mixed> $mergedConfig */
    protected function loadInternal(array $mergedConfig, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $connectionName = $mergedConfig['dbal']['connection_name'];
        $container->getDefinition(DbSource::class)
            ->setArgument(0, new Reference("doctrine.dbal.{$connectionName}_connection"));

        $cache = $mergedConfig['cache'];
        if (!$cache['enabled']) {
            return;
        }

        $redis = $cache['redis_connection'];
        $container->setParameter('landingi_toggle_redis_connection', [
            'scheme' => $redis['schema'],
            'host' => $redis['host'],
            'port' => $redis['port'],
        ]);
        $container->setParameter('landingi_toggle.cache.ttl', $cache['ttl']);
        $loader->load('redis.yaml');

        $container->getDefinition(FeatureFlagsCollectionFactory::class)
            ->replaceArgument(0, new Reference(CachingSource::class));
    }
}
