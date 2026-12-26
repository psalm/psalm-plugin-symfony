<?php

use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Psalm\Plugin\EventHandler\AddTaintsInterface;
use Psalm\Plugin\EventHandler\Event\AddRemoveTaintsEvent;
use Psalm\Plugin\EventHandler\RemoveTaintsInterface;
use Psalm\Type\TaintKind;

/**
 * The calls of a function or a method named clean... escape the html they return, those named dirty... add it
 */
final class TaintHandler implements AddTaintsInterface, RemoveTaintsInterface
{
    public static function addTaints(AddRemoveTaintsEvent $event): int
    {
        return str_starts_with(self::getCalledName($event), 'dirty') ? TaintKind::INPUT_HTML : 0;
    }

    public static function removeTaints(AddRemoveTaintsEvent $event): int
    {
        return str_starts_with(self::getCalledName($event), 'clean') ? TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES : 0;
    }

    private static function getCalledName(AddRemoveTaintsEvent $event): string
    {
        $expr = $event->getExpr();

        return match (true) {
            $expr instanceof Expr\FuncCall && $expr->name instanceof Name => $expr->name->getLast(),
            ($expr instanceof Expr\StaticCall || $expr instanceof Expr\MethodCall) && $expr->name instanceof Identifier => $expr->name->name,
            default => '',
        };
    }
}
