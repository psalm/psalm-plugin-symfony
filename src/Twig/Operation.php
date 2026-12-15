<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

/**
 * What a template does with values which can be objects, as TemplateEvaluator evaluates it: what TemplateReads keeps of
 * the syntax tree of the template, far smaller than it.
 *
 * @psalm-immutable
 */
final class Operation
{
    /** evaluates its operands, and gives nothing */
    public const SEQUENCE = 0;

    /** gives the value of the variable $name */
    public const VARIABLE = 1;

    /** gives the attribute $name (see TemplateReads::getAttributeStep()), read by the node $id, of its first operand */
    public const ATTRIBUTE = 2;

    /** gives the items of its operand */
    public const ITEMS = 3;

    /** sets the variable $name to its operand; it can keep its value if $flag */
    public const SET = 4;

    /** evaluates its second operand with the variable $name set to its first one, and the variable $id to a key */
    public const LOOP = 5;

    /** calls an arrow function of the operation having it as an operand: its parameters are those after its body */
    public const ARROW = 6;

    /** displays the template $name, giving it its operands, and the variables of the template if $flag */
    public const INCLUDE = 7;

    /** calls the macro $id of the template $name with its operands */
    public const MACRO = 8;

    /** gives an INCLUDE, or a MACRO, its operand, as the variable, or the position or the name, $name */
    public const ARGUMENT = 9;

    /**
     * @param self::*    $kind
     * @param list<self> $operands
     */
    public function __construct(
        public readonly int $kind,
        public readonly array $operands = [],
        public readonly ?string $name = null,
        public readonly string $id = '',
        public readonly bool $flag = false,
    ) {
    }
}
