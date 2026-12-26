<?php

use Psalm\Codebase;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Storage\ClassLikeStorage;
use Psalm\SymfonyPsalmPlugin\Twig\AttributeProviderInterface;
use Psalm\SymfonyPsalmPlugin\Twig\Context;

/**
 * The attribute `name` of an object gives what its method get_name() returns
 */
final class AccessorProvider implements AfterCodebasePopulatedInterface, AttributeProviderInterface
{
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        Context::addAttributeProvider(self::class);
    }

    public static function getAttributeSources(Codebase $codebase, TaintFlowGraph $graph, ?ClassLikeStorage $class, string $attribute): array
    {
        $methodId = $class?->declaring_method_ids['get_'.strtolower($attribute)] ?? null;
        if (null === $methodId) {
            return [];
        }

        $method = $codebase->methods->getStorage($methodId);

        return [[DataFlowNode::getForMethodReturn($codebase->methods->getCasedMethodId($methodId), $method), $method->return_type]];
    }
}
