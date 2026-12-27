<?php // The argument of prototype() tells which node definition it returns

namespace Configuration;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;

$rootNode = (new TreeBuilder('connections'))->getRootNode();

// These are no assertType() calls, as the node definitions have a type parameter in some versions of Symfony only

/** @psalm-trace $array */
// error: Trace "$array: Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition"
$array = $rootNode->requiresAtLeastOneElement()->useAttributeAsKey('name')->prototype('array');

/** @psalm-trace $enum */
// error: Trace "$enum: Symfony\Component\Config\Definition\Builder\EnumNodeDefinition"
$enum = $rootNode->prototype('enum');
