<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Codebase;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TClassStringMap;
use Psalm\Type\Atomic\TIterable;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;
use Twig\Environment;

/**
 * Evaluates a template with the types of the variables it is rendered with, to give each attribute it reads what Twig
 * gives for it from the objects it reads it of (see ObjectAttributes). The templates it displays and the macros it calls
 * are evaluated with what it gives them, once for the same types.
 *
 * Only the objects of a value, and the arrays they can be in, matter. An object of null is of a class the analysis can't
 * tell, and stands for all the others.
 *
 * @psalm-type Values = array<string, TNamedObject|ArrayValue|null> what a value can be, by what tells it from the others
 */
final class TemplateEvaluator
{
    /**
     * The most calls of a template or of a macro by itself, each with other types than the one before, which are given
     * the arrays and the type arguments of the objects they are called with: a call giving itself an array of what it is
     * given would never end. The arrays given to the deeper ones are of an unknown type, so that none of their taints is
     * lost, and their objects only keep their class.
     */
    public const MAX_RECURSION = 8;

    /** @var array<string, array<string, true>> template, or macro => the types it was evaluated with */
    private static array $evaluated = [];

    /** @var array<string, int> template, or macro => how many evaluations of it are in progress */
    private static array $depths = [];

    /** @var array<string, Values> type and attribute => what Twig gives for the attribute of an object of the type */
    private static array $attributes = [];

    /**
     * @param array<string, Values> $variables
     * @param Values                $others    what the other variables hold
     */
    private function __construct(
        private readonly Codebase $codebase,
        private readonly TaintFlowGraph $graph,
        private readonly Environment $twig,
        private readonly string $templateName,
        private array $variables,
        private readonly array $others,
    ) {
    }

    /**
     * Evaluates the template $templateName rendered with variables of the types $types, the others, if any, of the type
     * $others.
     *
     * @param array<array-key, Union> $types
     */
    public static function evaluate(Codebase $codebase, TaintFlowGraph $graph, Environment $twig, string $templateName, array $types, ?Union $others = null): void
    {
        $variables = [];
        foreach ($types as $name => $type) {
            $variables[(string) $name] = self::getValues($codebase, [$type]);
        }

        self::call($codebase, $graph, $twig, $templateName, '', $variables, null === $others ? [] : self::getValues($codebase, [$others]));
    }

    /**
     * The node of what the attribute $id (see TemplateReads::getAttributeIds()) of the template reads of objects.
     *
     * @psalm-pure
     */
    public static function getAttributeNode(string $templateName, string $id): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#attribute '.$id);
    }

    /**
     * The node of the name of the attribute $id of the template, if it is only known when rendering: the magic methods
     * Twig may call for it take it.
     *
     * @psalm-pure
     */
    public static function getAttributeNameNode(string $templateName, string $id): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#attribute name '.$id);
    }

    /**
     * @param array<string, Values> $variables
     * @param Values                $others
     */
    private static function call(Codebase $codebase, TaintFlowGraph $graph, Environment $twig, string $templateName, string $macroName, array $variables, array $others): void
    {
        $reads = TemplateReads::get($twig, $templateName);
        $callee = $templateName.'#'.$macroName;
        $depth = self::$depths[$callee] ?? 0;
        $given = [];
        $signature = '';
        foreach ('' === $macroName ? $reads->getVariables() : array_map('strval', array_keys($variables)) as $name) {
            $values = $variables[$name] ?? $others;
            $given[$name] = $values = self::MAX_RECURSION <= $depth ? self::simplify($values) : $values;
            if ([] !== $values) {
                $signature .= $name.':'.implode('|', array_keys($values)).';';
            }
        }

        if (isset(self::$evaluated[$callee][$signature])) {
            return;
        }

        self::$evaluated[$callee][$signature] = true;
        self::$depths[$callee] = $depth + 1;
        (new self($codebase, $graph, $twig, $templateName, $given, '' === $macroName ? $others : []))->run($reads->getOperation($macroName));
        self::$depths[$callee] = $depth;
    }

    /**
     * The values $values without the arrays and the type arguments (see MAX_RECURSION).
     *
     * @param Values $values
     *
     * @return Values
     */
    private static function simplify(array $values): array
    {
        $simple = [];
        foreach ($values as $value) {
            if (!$value instanceof TNamedObject) {
                return ['*' => null];
            }
            $simple[strtolower($value->value)] = new TNamedObject($value->value);
        }

        return $simple;
    }

    /**
     * The values of the types $types, those of the attributes of $receiver if it is given.
     *
     * @param list<Union> $types
     *
     * @return Values
     */
    private static function getValues(Codebase $codebase, array $types, ?TNamedObject $receiver = null): array
    {
        $values = [];
        foreach (ObjectAttributes::getObjects($codebase, $types, $receiver) as $object) {
            $values[null === $object ? '*' : strtolower($object->getId())] = $object;
        }

        foreach ($types as $type) {
            foreach (ObjectAttributes::getAtomics($codebase, $type) as $atomic) {
                if ($atomic instanceof TArray || $atomic instanceof TKeyedArray || $atomic instanceof TClassStringMap || $atomic instanceof TIterable) {
                    $array = new ArrayValue($atomic, $receiver);
                    $values[$array->id] = $array;
                }
            }
        }

        return $values;
    }

    /**
     * What gives any of $values.
     *
     * @param list<Values> $values
     *
     * @return Values
     */
    private static function join(array $values): array
    {
        $joined = array_replace([], ...$values);

        return \array_key_exists('*', $joined)
            ? array_filter($joined, static fn (TNamedObject|ArrayValue|null $value): bool => !$value instanceof TNamedObject)
            : $joined;
    }

    /**
     * @return Values what $operation gives
     */
    private function run(Operation $operation): array
    {
        $name = (string) $operation->name;
        switch ($operation->kind) {
            case Operation::VARIABLE:
                return $this->variables[$name] ?? $this->others;

            case Operation::ATTRIBUTE:
                return $this->readAttribute($this->runOperands($operation->operands)[0], $name, $operation->id);

            case Operation::ITEMS:
                return $this->getItems($this->run($operation->operands[0]));

            case Operation::SET:
                $values = $this->run($operation->operands[0]);
                $this->variables[$name] = $operation->flag ? self::join([$this->variables[$name] ?? $this->others, $values]) : $values;

                return [];

            case Operation::LOOP:
                $this->runWith([$operation->id => [], $name => $this->run($operation->operands[0])], $operation->operands[1]);

                return [];

            case Operation::INCLUDE:
                $arguments = $this->getArguments($operation->operands);
                self::call($this->codebase, $this->graph, $this->twig, $name, '', [...$operation->flag ? $this->variables : [], ...$arguments], $operation->flag ? $this->others : []);

                return [];

            case Operation::MACRO:
                $this->callMacro($name, $operation->id, $operation->operands);

                return [];

            default:
                $this->runOperands($operation->operands);

                return [];
        }
    }

    /**
     * Runs $operation with the variables $variables, which then take back their values.
     *
     * @param array<array-key, Values> $variables
     *
     * @return Values
     */
    private function runWith(array $variables, Operation $operation): array
    {
        $outer = array_intersect_key($this->variables, $variables);
        $this->variables = array_replace($this->variables, $variables);
        $values = $this->run($operation);
        $this->variables = array_replace(array_diff_key($this->variables, $variables), $outer);

        return $values;
    }

    /**
     * What each of $operands gives. The arrow functions among them are called with the others, and with their items.
     *
     * @param list<Operation> $operands
     *
     * @return list<Values>
     */
    private function runOperands(array $operands): array
    {
        $given = array_map(fn (Operation $operand): array => Operation::ARROW === $operand->kind ? [] : $this->run($operand), $operands);
        foreach ($operands as $operand) {
            if (Operation::ARROW === $operand->kind) {
                $values = self::join($given);
                $this->runArrow($operand, self::join([$values, $this->getItems($values)]));
            }
        }

        return $given;
    }

    /**
     * @param Values $values what each of its parameters is given
     *
     * @return Values what the arrow function gives
     */
    private function runArrow(Operation $arrow, array $values): array
    {
        $names = array_map(static fn (Operation $parameter): string => (string) $parameter->name, \array_slice($arrow->operands, 1));

        return $this->runWith(array_fill_keys($names, $values), $arrow->operands[0]);
    }

    /**
     * @param list<Operation> $operands
     *
     * @return array<array-key, Values> the values of the ARGUMENT operations $operands, by name
     */
    private function getArguments(array $operands): array
    {
        $arguments = [];
        foreach ($operands as $operand) {
            $arguments[(string) $operand->name] = $this->run($operand->operands[0]);
        }

        return $arguments;
    }

    /**
     * Calls the macro $macroName of $templateName with the ARGUMENT operations $operands: the arguments it has no
     * parameter for are in `varargs`, or in the variable it declares for them. An argument without a name can be any.
     *
     * @param list<Operation> $operands
     */
    private function callMacro(string $templateName, string $macroName, array $operands): void
    {
        $macro = TemplateReads::get($this->twig, $templateName)->getMacros()[$macroName];
        $names = TemplateReads::getMacroParameters($macro);
        $variables = array_fill_keys($names, []);
        $others = [];
        $varargs = [];
        foreach ($operands as $operand) {
            $values = $this->run($operand->operands[0]);
            $argument = $operand->name;
            if (null === $argument) {
                foreach ($names as $name) {
                    $variables[$name] = self::join([$variables[$name], $values]);
                }
                $others[] = $values;
                continue;
            }

            $name = ctype_digit($argument) ? $names[(int) $argument] ?? null : $argument;
            if (null !== $name && isset($variables[$name])) {
                $variables[$name] = self::join([$variables[$name], $values]);
            } else {
                $varargs[ctype_digit($argument) ? (int) $argument - \count($names) : $argument] = $values;
            }
        }

        $array = new ArrayValue(null, values: $varargs, others: self::join($others));
        $variadicName = $macro->hasAttribute('variadic_name') ? $macro->getAttribute('variadic_name') : null;
        foreach (['varargs', ...\is_string($variadicName) ? [$variadicName] : []] as $name) {
            $variables[$name] = [] === $varargs && [] === $others ? [] : [$array->id => $array];
        }

        self::call($this->codebase, $this->graph, $this->twig, $templateName, $macroName, $variables, []);
    }

    /**
     * The values Twig gives for the attribute $attribute (see TemplateReads::getAttributeStep()) of $receiver: those of
     * its keys, and what its objects give, which the node of the attribute $id of the template takes.
     *
     * @param Values $receiver
     *
     * @return Values
     */
    private function readAttribute(array $receiver, string $attribute, string $id): array
    {
        $values = [];
        $objects = [];
        foreach ($receiver as $type => $value) {
            if ($value instanceof ArrayValue) {
                $values[] = $this->getKey($value, $attribute);
                continue;
            }

            $objects[] = $value;
            $values[] = null === $value ? ['*' => null] : self::$attributes[$type.' '.$attribute] ??= self::getValues(
                $this->codebase,
                ObjectAttributes::getAttributeTypes($this->codebase, $this->graph, $value, $attribute),
                $value,
            );
        }

        if ([] !== $objects) {
            $node = self::getAttributeNode($this->templateName, $id);
            $this->graph->addNode($node);
            foreach ($objects as $object) {
                $source = ObjectAttributes::getObjectAttribute($this->codebase, $this->graph, $object, $attribute);
                if (null !== $source) {
                    $this->graph->addPath($source, $node, 'arg');
                }
            }

            if (null === TemplateReads::parseAttribute($attribute)[0]) {
                $name = self::getAttributeNameNode($this->templateName, $id);
                $this->graph->addNode($name);
                ObjectAttributes::taintAttributeName($this->codebase, $this->graph, $objects, $attribute, $name, $node);
            }
        }

        return self::join($values);
    }

    /**
     * @return Values the values of the key $attribute (see TemplateReads::getAttributeStep()) of $array
     */
    private function getKey(ArrayValue $array, string $attribute): array
    {
        [$name, $isMethodCall] = TemplateReads::parseAttribute($attribute);
        if ($isMethodCall) {
            return [];
        }

        $type = $array->type;
        if (null === $type) {
            return self::join([...null === $name ? array_values($array->values) : [$array->values[$name] ?? []], $array->others]);
        }

        $value = match (true) {
            $type instanceof TKeyedArray => null === $name
                ? $type->getGenericValueType()
                : $type->properties[$name] ?? $type->fallback_params[1] ?? null,
            $type instanceof TArray => $type->type_params[1],
            $type instanceof TClassStringMap => $type->value_param,
            default => null,
        };

        return null === $value ? [] : self::getValues($this->codebase, [$value], $array->receiver);
    }

    /**
     * The items a loop over $values gives: those of its arrays and of its traversable objects.
     *
     * @param Values $values
     *
     * @return Values
     */
    private function getItems(array $values): array
    {
        $items = [];
        foreach ($values as $value) {
            if ($value instanceof ArrayValue && null === $value->type) {
                $items = [...$items, ...array_values($value->values), $value->others];
                continue;
            }

            $type = $value instanceof ArrayValue ? $value->type : $value;
            $items[] = null === $type ? ['*' => null] : self::getValues(
                $this->codebase,
                ObjectAttributes::getItemTypes($this->codebase, new Union([$type])),
                $value instanceof ArrayValue ? $value->receiver : $value,
            );
        }

        return self::join($items);
    }
}
