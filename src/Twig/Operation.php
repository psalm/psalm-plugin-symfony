<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Twig\TwigFilter;
use Twig\TwigFunction;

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

    /** gives an INCLUDE, a MACRO, a WITH or an ARRAY its operand, as the variable, the position, the name or the key $name, null if the analysis can't tell it */
    public const ARGUMENT = 9;

    /** gives an INCLUDE, a WITH or an ARRAY the items of its operand, under their keys */
    public const SPREAD = 10;

    /** gives what any of its operands gives */
    public const UNION = 11;

    /** gives an array of its operands */
    public const ARRAY = 12;

    /** calls the filter or the function $callable, if the analysis can tell it, with its operands */
    public const CALL = 13;

    /** calls its second operand, an arrow function, with each item of its first one, and gives what it returns; if $flag, first with what it returned before, at first its third operand, which it also gives (`reduce`) */
    public const MAP = 14;

    /** evaluates its first operand with the variables of the template, and those the other ones give like to an INCLUDE */
    public const WITH = 15;

    /** gives a value the analysis can't tell */
    public const UNKNOWN = 16;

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
        public readonly TwigFilter|TwigFunction|null $callable = null,
    ) {
    }
}
