<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Handler;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Storage\ClassLikeStorage;

final class RequiredSetterHandler implements AfterClassLikeVisitInterface
{
    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event)
    {
        $stmt = $event->getStmt();
        $storage = $event->getStorage();

        $stmt_source = $event->getStatementsSource();
        $aliases = $stmt_source->getAliases();

        if (!$stmt instanceof Class_) {
            return;
        }

        foreach ($stmt->getMethods() as $method) {
            // Check for PhpDoc annotation
            $docComment = $method->getDocComment();
            if ($docComment instanceof Doc && false !== strpos($docComment->getText(), '@required')) {
                self::markAsInitializedProperties($storage, $method->getStmts() ?? []);
            }

            // Check for attribute annotation
            foreach ($method->getAttrGroups() as $attrGroup) {
                foreach ($attrGroup->attrs as $attribute) {
                    /** @var lowercase-string $lcName */
                    $lcName = $attribute->name->toLowerString();
                    if (array_key_exists($lcName, $aliases->uses)) {
                        $name = $aliases->uses[$lcName];
                    } else {
                        $name = $attribute->name->toString();
                    }
                    if ('Symfony\Contracts\Service\Attribute\Required' === $name) {
                        self::markAsInitializedProperties($storage, $method->getStmts() ?? []);
                    }
                }
            }
        }
    }

    /** @param array<Node> $stmts */
    private static function markAsInitializedProperties(ClassLikeStorage $storage, array $stmts): void
    {
        foreach (self::getAssignedProperties($stmts) as $property) {
            if (array_key_exists($property, $storage->properties)) {
                $storage->initialized_properties[$property] = true;
            }
        }
    }

    /**
     * @param array<Node> $stmts
     *
     * @return list<string> the properties of `$this` that the statements assign
     */
    private static function getAssignedProperties(array $stmts): array
    {
        $finder = new NodeFinder();
        $assignments = [
            ...$finder->findInstanceOf($stmts, Expr\Assign::class),
            ...$finder->findInstanceOf($stmts, Expr\AssignRef::class),
            ...$finder->findInstanceOf($stmts, Expr\AssignOp\Coalesce::class),
        ];

        $targets = [];
        foreach ($assignments as $assignment) {
            $targets[] = $assignment->var;
        }
        foreach ($finder->findInstanceOf($stmts, Arg::class) as $arg) {
            // possibly passed by reference
            $targets[] = $arg->value;
        }

        $properties = [];
        while (null !== $target = array_pop($targets)) {
            // $this->a[] = $x
            while ($target instanceof Expr\ArrayDimFetch) {
                $target = $target->var;
            }

            if ($target instanceof Expr\List_) {
                // [$this->a, $this->b] = $x
                foreach ($target->items as $item) {
                    if (null !== $item) {
                        $targets[] = $item->value;
                    }
                }
            } elseif ($target instanceof Expr\PropertyFetch
                && $target->var instanceof Expr\Variable
                && 'this' === $target->var->name
                && $target->name instanceof Node\Identifier
            ) {
                $properties[] = $target->name->name;
            }
        }

        return $properties;
    }
}
