<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Codebase;
use Psalm\Internal\Codebase\InternalCallMapHandler;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Type;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TClassStringMap;
use Psalm\Type\Atomic\TIterable;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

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

    /** @var array<string, Values> filter, or function => what it returns */
    private static array $returns = [];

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
        private array $others,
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
        $others = self::MAX_RECURSION <= $depth ? self::simplify($others) : $others;
        $given = [];
        $signature = '' === $macroName && [] !== $others ? '*:'.implode('|', array_keys($others)).';' : '';
        $names = '' === $macroName ? $reads->getVariables() : [];
        // `_context` gives all of them
        $names = array_unique('' !== $macroName || \in_array('_context', $names, true) ? [...$names, ...array_map('strval', array_keys($variables))] : $names);
        sort($names, \SORT_STRING);
        foreach ($names as $name) {
            if ('_context' === $name && !isset($variables[$name])) {
                continue;
            }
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

        ksort($simple, \SORT_STRING);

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

        ksort($values, \SORT_STRING);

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
        if (\array_key_exists('*', $joined)) {
            $joined = array_filter($joined, static fn (TNamedObject|ArrayValue|null $value): bool => !$value instanceof TNamedObject);
        }
        ksort($joined, \SORT_STRING);

        return $joined;
    }

    /**
     * @return Values what $operation gives
     */
    private function run(Operation $operation): array
    {
        $name = (string) $operation->name;
        switch ($operation->kind) {
            case Operation::VARIABLE:
                return $this->variables[$name] ?? ('_context' === $name ? self::getArray($this->variables, $this->others) : $this->others);

            case Operation::UNION:
                return self::join($this->runOperands($operation->operands));

            case Operation::ARRAY:
                return self::getArray(...$this->getEntries($operation->operands));

            case Operation::CALL:
                $this->runOperands($operation->operands);

                return null === $operation->callable ? ['*' => null] : $this->getReturnValues($operation->callable);

            case Operation::UNKNOWN:
                return ['*' => null];

            case Operation::MAP:
                $array = $this->run($operation->operands[0]);
                $items = $this->getItems($array);
                $arrow = $operation->operands[1];
                if ('reduce' === $name) {
                    $initial = $this->run($operation->operands[2]);
                    $returned = self::join([$initial, $this->runArrow($arrow, [$initial, $items, []])]);

                    return self::join([$returned, $this->runArrow($arrow, [$returned, $items, []])]);
                }

                $returned = $this->runArrow($arrow, 'sort' === $name ? [$items, $items] : [$items, []]);

                return match ($name) {
                    'filter', 'sort' => $array,
                    'find' => $items,
                    default => $returned,
                };

            case Operation::WITH:
                $outer = [$this->variables, $this->others];
                [$this->variables, $this->others] = $this->getEntries(
                    \array_slice($operation->operands, 1),
                    $operation->flag ? $this->variables : [],
                    $operation->flag ? $this->others : [],
                    true,
                );
                $this->run($operation->operands[0]);
                [$this->variables, $this->others] = $outer;

                return [];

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
                [$variables, $others] = $this->getEntries(
                    $operation->operands,
                    $operation->flag ? $this->variables : [],
                    $operation->flag ? $this->others : [],
                    true,
                );
                self::call($this->codebase, $this->graph, $this->twig, $name, '', $variables, $others);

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
                $this->runArrow($operand, array_fill(0, \count($operand->operands) - 1, self::join([$values, $this->getItems($values)])));
            }
        }

        return $given;
    }

    /**
     * @param list<Values> $arguments
     *
     * @return Values what the arrow function $arrow gives for $arguments
     */
    private function runArrow(Operation $arrow, array $arguments): array
    {
        $parameters = [];
        foreach (\array_slice($arrow->operands, 1) as $position => $parameter) {
            $parameters[(string) $parameter->name] = $arguments[$position] ?? [];
        }

        return $this->runWith($parameters, $arrow->operands[0]);
    }

    /**
     * @param array<array-key, Values> $values
     * @param Values                   $others
     *
     * @return Values
     */
    private static function getArray(array $values, array $others): array
    {
        $array = new ArrayValue(null, values: $values, others: $others);

        return [$array->id => $array];
    }

    /**
     * The values of the array, or of the variables, $values, the others being $others, once given those of the ARGUMENT
     * and SPREAD operations $operands. If $stringKeysOnly, integer keys (which can't name Twig variables) are ignored.
     *
     * @param list<Operation>          $operands
     * @param array<array-key, Values> $values
     * @param Values                   $others
     *
     * @return array{array<array-key, Values>, Values}
     */
    private function getEntries(array $operands, array $values = [], array $others = [], bool $stringKeysOnly = false): array
    {
        foreach ($operands as $operand) {
            // the key of an ARGUMENT, if it is only known when rendering, only reads
            $value = $this->runOperands($operand->operands)[0];
            if (Operation::ARGUMENT === $operand->kind && null !== $operand->name) {
                if (!$stringKeysOnly || !ctype_digit($operand->name)) {
                    $values[$operand->name] = $value;
                }
                continue;
            }

            // of a SPREAD, the values each array gives its keys, and those of the keys the analysis can't tell
            $unknown = Operation::SPREAD === $operand->kind ? [] : [$value];
            $unknownInt = [];
            foreach (Operation::SPREAD === $operand->kind ? $value : [] as $id => $array) {
                $known = [];
                if ($array instanceof ArrayValue && null === $array->type) {
                    $known = $array->values;
                    $unknown[] = $array->others;
                } elseif ($array instanceof ArrayValue && $array->type instanceof TKeyedArray) {
                    foreach ($array->type->properties as $key => $property) {
                        $known[$key] = self::join([
                            self::getValues($this->codebase, [$property], $array->receiver),
                            $property->possibly_undefined ? $values[$key] ?? $others : [],
                        ]);
                    }
                    $unknown[] = null === $array->type->fallback_params ? [] : self::getValues($this->codebase, [$array->type->fallback_params[1]], $array->receiver);
                } else {
                    $unknown[] = $this->getItems([$id => $array]);
                }

                foreach ($known as $key => $keyValue) {
                    if (\is_int($key)) {
                        // its position changes, and it can't overwrite string keys or name a Twig variable
                        if (!$stringKeysOnly) {
                            $unknownInt[] = $keyValue;
                        }
                    } else {
                        $values[$key] = 1 === \count($value) ? $keyValue : self::join([$values[$key] ?? $others, $keyValue]);
                    }
                }
            }

            $unknown = self::join($unknown);
            $unknownInt = self::join($unknownInt);
            if ([] !== $unknown || [] !== $unknownInt) {
                foreach ($values as $key => $knownValue) {
                    $values[$key] = self::join(\is_int($key) ? [$knownValue, $unknown, $unknownInt] : [$knownValue, $unknown]);
                }
                $others = self::join([$others, $unknown, $unknownInt]);
            }
        }

        return [$values, $others];
    }

    /**
     * What the filter, or the function, $twigCallable returns: the objects of the declared return type of its PHP callable, which
     * can be of any class if it has none.
     *
     * @return Values
     */
    private function getReturnValues(TwigFilter|TwigFunction $twigCallable): array
    {
        $key = $twigCallable::class.' '.$twigCallable->getName();
        if (isset(self::$returns[$key])) {
            return self::$returns[$key];
        }

        $callable = $twigCallable->getCallable();
        $targets = null === $callable ? [] : Context::getCallableTargets($this->codebase, $callable);
        if ([] !== $targets) {
            $types = array_map(static fn (array $target): Union => $target[1]->return_type ?? Type::getMixed(), $targets);
        } else {
            $callables = self::getCallMapCallables($callable);
            $types = null === $callables
                ? [Type::getMixed()]
                : array_map(static fn (TCallable $signature): Union => $signature->return_type ?? Type::getMixed(), $callables);
        }

        return self::$returns[$key] = self::getValues($this->codebase, $types);
    }

    /**
     * The call-map signatures of a PHP builtin callable (string name or first-class closure), if any.
     *
     * @param callable|array{0: class-string|object, 1: string}|string|null $callable
     *
     * @return non-empty-list<TCallable>|null
     */
    private static function getCallMapCallables(mixed $callable): ?array
    {
        if ($callable instanceof \Closure) {
            $reflection = new \ReflectionFunction($callable);
            if (str_contains($reflection->getName(), '{closure') || null !== $reflection->getClosureThis() || null !== $reflection->getClosureScopeClass()) {
                return null;
            }
            $callable = $reflection->getName();
        }

        if (!\is_string($callable) || '' === $callable || !InternalCallMapHandler::inCallMap($callable)) {
            return null;
        }

        return InternalCallMapHandler::getCallablesFromCallMap($callable);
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

        $unpacked = self::join($others);
        $array = self::getArray(array_map(static fn (array $values): array => self::join([$values, $unpacked]), $varargs), $unpacked);
        $variadicName = $macro->hasAttribute('variadic_name') ? $macro->getAttribute('variadic_name') : null;
        foreach (['varargs', ...\is_string($variadicName) ? [$variadicName] : []] as $name) {
            $variables[$name] = [] === $varargs && [] === $unpacked ? [] : $array;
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

        // the filter `column` reads an attribute which is not one of the template
        if ([] !== $objects && '' !== $id) {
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
            return null === $name ? self::join([...array_values($array->values), $array->others]) : $array->values[$name] ?? $array->others;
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
