<?php // ArrayNodeDefinition correctly resolves prototype($foo) return type

namespace Configuration\ArrayNodeDefinitionCorrectlyResolvesPrototype;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    #[\Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('connections');

        /** @psalm-trace $arrayNode */
        // error: Trace "$arrayNode: Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition"
        $arrayNode = $treeBuilder->getRootNode()
            ->requiresAtLeastOneElement()
            ->useAttributeAsKey('name')
            ->prototype('array');

        /** @psalm-trace $enumNode */
        // error: Trace "$enumNode: Symfony\Component\Config\Definition\Builder\EnumNodeDefinition"
        $enumNode = $treeBuilder->getRootNode()->prototype('enum');

        return $treeBuilder;
    }
}
