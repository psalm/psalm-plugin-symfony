<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Codebase;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Type\Union;

/**
 * Gives what Twig reads for an attribute of an object through code the analysis can't follow, like a magic `__get`
 * calling a method named after the attribute. A plugin registers it with Context::addAttributeProvider() before the
 * analysis, for example in an AfterCodebasePopulatedInterface handler.
 *
 * @experimental it uses internal classes of Psalm, which can change in any release
 */
interface AttributeProviderInterface
{
    /**
     * What Twig gives for the attribute $attribute, `name`, or `name()` for a method call, or `*` and `*()` for one
     * whose name is only known when rendering, of an object of the class of $class or of a class extending it, or of
     * any class if $class is null. It is also asked for `name` for a key of an ArrayAccess, `object['name']`.
     *
     * Returns the nodes its taints come from, each with the type of what it gives, whose attributes a chain like
     * `name.next` reads, or null if it is unknown.
     *
     * @return list<array{DataFlowNode, Union|null}>
     */
    public static function getAttributeSources(Codebase $codebase, TaintFlowGraph $graph, ?ClassLikeStorage $class, string $attribute): array;
}
