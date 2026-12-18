<?php
declare(strict_types=1);

namespace Landingi\ToggleBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('landingi_toggle');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('dbal')->isRequired()
                    ->children()
                        ->scalarNode('connection_name')->isRequired()->cannotBeEmpty()->end()
                    ->end()
                ->end()
                ->arrayNode('cache')->isRequired()
                    // Prevent Symfony from normalizing a bare true to an empty override.
                    ->treatTrueLike(true)
                    ->children()
                        ->booleanNode('enabled')->isRequired()->treatNullLike(null)
                            ->validate()->ifNull()->thenInvalid('Expected a boolean.')->end()
                        ->end()
                        ->integerNode('ttl')->end()
                        ->arrayNode('redis_connection')
                            ->children()
                                ->scalarNode('schema')->defaultValue('tcp')->cannotBeEmpty()
                                    ->validate()
                                        ->ifTrue(static fn (mixed $value): bool => !is_string($value))
                                        ->thenInvalid('Expected a Redis connection scheme.')
                                    ->end()
                                ->end()
                                ->scalarNode('host')->end()
                                ->integerNode('port')->defaultValue(6379)->end()
                            ->end()
                        ->end()
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $cache): bool => $cache['enabled'] && !isset($cache['ttl']))
                        ->thenInvalid('Set "ttl" in seconds when caching is enabled.')
                    ->end()
                    ->validate()
                        ->ifTrue(static function (array $cache): bool {
                            $host = $cache['redis_connection']['host'] ?? null;

                            return $cache['enabled'] && (!is_string($host) || trim($host) === '');
                        })
                        ->thenInvalid('Set a nonempty "redis_connection.host" when caching is enabled.')
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
