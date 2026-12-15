<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\CoreExtension;
use Twig\Extension\EscaperExtension;
use Twig\Node\EmbedNode;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Expression\ArrowFunctionExpression;
use Twig\Node\Expression\AssignNameExpression;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Expression\FunctionExpression;
use Twig\Node\Expression\GetAttrExpression;
use Twig\Node\Expression\MacroReferenceExpression;
use Twig\Node\Expression\NameExpression;
use Twig\Node\Expression\TestExpression;
use Twig\Node\Expression\Unary\SpreadUnary;
use Twig\Node\ForNode;
use Twig\Node\IfNode;
use Twig\Node\ImportNode;
use Twig\Node\IncludeNode;
use Twig\Node\MacroNode;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Node\SetNode;
use Twig\Node\WithNode;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * What a template does with the objects it is given (see Operation), in the order TaintAnalysisVisitor analyzes it.
 */
final class TemplateReads
{
    /** The prefix Twig gives the names it reserves (Twig\Node\Expression\TempNameExpression::RESERVED_NAME_PREFIX) */
    private const RESERVED_NAME_PREFIX = "\u{035C}";

    /** The name of an attribute only known when rendering (see getAttributeStep()) */
    public const ANY_ATTRIBUTE = '*';

    /** @var array<string, self> template name => what it reads */
    private static array $templates = [];

    /** @var array<string, true> the variables the template reads, and those of its macros */
    private array $names = [];

    /** @var array<string, true> the templates it gives its variables to */
    private array $includedTemplates = [];

    /** @var list<string>|null */
    private ?array $variables = null;

    private Operation $operation;

    /** @var array<string, MacroNode> */
    private array $macros = [];

    /** @var array<string, Operation> */
    private array $macroOperations = [];

    /** @var array<string, string> the templates whose macros the template imports, by the variable it imports them as (see getMacroImports()) */
    private array $macroImports = [];

    /** @var \WeakMap<GetAttrExpression, string> */
    private \WeakMap $attributeIds;

    /** @var array<array-key, ModuleNode> the templates the template embeds, by index: each one is read where its `embed` displays it */
    private array $embeddedTemplates = [];

    /** how many `if` and `for` the reading is in, whose body may not run */
    private int $conditionalDepth = 0;

    private function __construct(
        private readonly Environment $twig,
        private readonly string $templateName,
    ) {
        $this->operation = new Operation(Operation::SEQUENCE);
        /** @var \WeakMap<GetAttrExpression, string> $attributeIds */
        $attributeIds = new \WeakMap();
        $this->attributeIds = $attributeIds;
    }

    public static function get(Environment $twig, string $templateName): self
    {
        if (isset(self::$templates[$templateName])) {
            return self::$templates[$templateName];
        }

        self::$templates[$templateName] = $reads = new self($twig, $templateName);
        try {
            $tree = $twig->parse($twig->tokenize($twig->getLoader()->getSourceContext($templateName)));
        } catch (Error) {
            // a template the analysis can't find, as the loader has no namespaces, or can't parse, which its own analysis
            // reports (see TemplateFileAnalyzer::analyze())
            return $reads;
        }

        $reads->attributeIds = self::getAttributeIds($tree);
        $reads->macroImports = self::getMacroImports($tree, $templateName);
        // a template can import itself: its macros are known before what they do
        foreach ($tree->hasNode('macros') ? $tree->getNode('macros') : [] as $macro) {
            if ($macro instanceof MacroNode) {
                $reads->macros[(string) $macro->getAttribute('name')] = $macro;
            }
        }
        foreach ($reads->macros as $name => $macro) {
            $reads->macroOperations[$name] = $reads->read($macro->getNode('body'));
        }
        $reads->operation = $reads->read($tree);
        $reads->embeddedTemplates = [];

        return $reads;
    }

    /**
     * The variables the template reads from the context it is rendered with: those it reads, and those the templates it
     * gives its context to read (by `include`, `embed`, `extends` or `include()`). A variable it also sets is one of
     * them, as it may read it before.
     *
     * @return list<string>
     */
    public function getVariables(): array
    {
        if (null !== $this->variables) {
            return $this->variables;
        }

        $names = [];
        $templates = [$this->templateName => true];
        // templates can include each other
        for ($pending = [$this]; [] !== $pending;) {
            $reads = array_pop($pending);
            $names += $reads->names;
            foreach ($reads->includedTemplates as $templateName => $_) {
                if (!isset($templates[$templateName])) {
                    $templates[$templateName] = true;
                    $pending[] = self::get($this->twig, $templateName);
                }
            }
        }

        return $this->variables = array_map('strval', array_keys($names));
    }

    /**
     * What the template does, or its macro $macroName.
     */
    public function getOperation(string $macroName = ''): Operation
    {
        return $this->macroOperations[$macroName] ?? $this->operation;
    }

    /**
     * @return array<string, MacroNode>
     */
    public function getMacros(): array
    {
        return $this->macros;
    }

    /**
     * What tells each attribute the template of $module reads from the others: the same each time Twig parses it. Psalm
     * may analyze the template, and the calls rendering it, in different processes.
     *
     * @return \WeakMap<GetAttrExpression, string>
     */
    public static function getAttributeIds(ModuleNode $module): \WeakMap
    {
        /** @var \WeakMap<GetAttrExpression, string> $ids */
        $ids = new \WeakMap();
        $number = static function (Node $node) use (&$number, $ids): void {
            if ($node instanceof GetAttrExpression) {
                $ids[$node] = \count($ids).' '.self::getAttributeStep($node);
            }

            /** @var iterable<ModuleNode> $embeddedTemplates */
            $embeddedTemplates = $node instanceof ModuleNode ? $node->getAttribute('embedded_templates') ?? [] : [];
            foreach ([$node, $embeddedTemplates] as $children) {
                foreach ($children as $child) {
                    $number($child);
                }
            }
        };
        $number($module);

        return $ids;
    }

    /**
     * The attribute $expression reads: `a` for `variable.a`, `a()` for a method call, and `a{}` for a key read like
     * `variable['a']`, which of the objects only an ArrayAccess has. An attribute whose name is only known when
     * rendering, `attribute(variable, name)`, is `*`: any of them. The characters of a name that have a meaning are
     * escaped (see parseAttribute()).
     */
    public static function getAttributeStep(GetAttrExpression $expression): string
    {
        $attribute = $expression->getNode('attribute');

        return ($attribute instanceof ConstantExpression ? self::escapeAttributeName((string) $attribute->getAttribute('value')) : self::ANY_ATTRIBUTE)
            .match ($expression->getAttribute('type')) {
                'method' => '()',
                'array' => '{}',
                default => '',
            };
    }

    /**
     * The name of an attribute as getAttributeStep() gives it.
     *
     * @psalm-pure
     */
    public static function escapeAttributeName(string $name): string
    {
        return addcslashes($name, '\\*(){}');
    }

    /**
     * The name of the attribute $attribute (see getAttributeStep()), null if it is only known when rendering, and whether
     * it is a method call, `name()`, or a key read, `name{}`.
     *
     * @return array{string|null, bool, bool}
     *
     * @psalm-pure
     */
    public static function parseAttribute(string $attribute): array
    {
        $isMethodCall = str_ends_with($attribute, '()');
        $isKey = str_ends_with($attribute, '{}');
        $name = $isMethodCall || $isKey ? substr($attribute, 0, -2) : $attribute;

        return [self::ANY_ATTRIBUTE === $name ? null : stripcslashes($name), $isMethodCall, $isKey];
    }

    private function read(Node $node): Operation
    {
        if ($node instanceof NameExpression && !$node instanceof AssignNameExpression) {
            $name = (string) $node->getAttribute('name');
            $this->names[$name] = true;

            return new Operation(Operation::VARIABLE, name: $name);
        }

        if ($node instanceof GetAttrExpression) {
            return new Operation(Operation::ATTRIBUTE, $this->readOperands($node), self::getAttributeStep($node), $this->attributeIds[$node] ?? '');
        }

        if ($node instanceof ArrowFunctionExpression) {
            $parameters = [];
            foreach ($node->getNode('names') as $parameter) {
                $parameters[] = new Operation(Operation::VARIABLE, name: (string) $parameter->getAttribute('name'));
            }

            return new Operation(Operation::ARROW, [$this->read($node->getNode('expr')), ...$parameters]);
        }

        if ($node instanceof SetNode && !$node->getAttribute('capture')) {
            return $this->readSet($node);
        }

        if ($node instanceof ForNode) {
            $sequence = $this->read($node->getNode('seq'));
            ++$this->conditionalDepth;
            $body = $this->read($node->getNode('body'));
            $else = $node->hasNode('else') ? $this->read($node->getNode('else')) : null;
            --$this->conditionalDepth;

            $loop = new Operation(
                Operation::LOOP,
                [new Operation(Operation::ITEMS, [$sequence]), $body],
                (string) $node->getNode('value_target')->getAttribute('name'),
                (string) $node->getNode('key_target')->getAttribute('name'),
            );

            return null === $else ? $loop : self::getSequence([$loop, $else]);
        }

        if ($node instanceof IfNode) {
            ++$this->conditionalDepth;
            $operands = $this->readOperands($node);
            --$this->conditionalDepth;

            return self::getSequence($operands);
        }

        if ($node instanceof MacroNode) {
            // read where it is called
            return new Operation(Operation::SEQUENCE);
        }

        if ($node instanceof MacroReferenceExpression) {
            $called = self::getCalledMacro($this->twig, $node, $this->macroImports, $this->templateName);

            return null === $called
                ? self::getSequence($this->readOperands($node))
                : new Operation(Operation::MACRO, $this->readMacroArguments($node), $called[0], (string) $called[1]->getAttribute('name'));
        }

        if ($node instanceof WithNode) {
            return new Operation(
                Operation::WITH,
                [
                    $this->read($node->getNode('body')),
                    ...$this->readArguments($node->hasNode('variables') ? $node->getNode('variables') : null),
                ],
                flag: !$node->getAttribute('only'),
            );
        }

        $operands = [];
        $embeddedTemplate = null;
        if ($node instanceof ModuleNode) {
            foreach ($node->getAttribute('embedded_templates') ?? [] as $template) {
                if ($template instanceof ModuleNode) {
                    $this->embeddedTemplates[$template->getAttribute('index')] = $template;
                }
            }
        } elseif ($node instanceof EmbedNode) {
            $embeddedTemplate = $this->embeddedTemplates[$node->getAttribute('index')] ?? null;
        }

        $include = self::getInclude($node, $embeddedTemplate);
        if (null !== $include) {
            $operands[] = $this->readInclude(...$include);
        }

        if (null !== $embeddedTemplate) {
            // the blocks it overrides are displayed here, with the variables of the template unless `only`
            $arguments = $this->readArguments($node->hasNode('variables') ? $node->getNode('variables') : null);
            $operands[] = new Operation(Operation::WITH, [$this->read($embeddedTemplate->getNode('blocks')), ...$arguments], flag: !$node->getAttribute('only'));
        }

        if ($node instanceof IncludeNode && (null !== $include || null !== $embeddedTemplate)) {
            return self::getSequence($operands);
        }

        // what an `include` is given is read above, what the function `include` gives is a string
        if (null !== $include || null !== $embeddedTemplate || !$node instanceof AbstractExpression) {
            return self::getSequence([...$operands, ...$this->readOperands($node)]);
        }

        return $this->readExpression($node);
    }

    /**
     * What $node is made of; the arguments of a call are operands of the call.
     *
     * @return list<Operation>
     */
    private function readOperands(Node $node): array
    {
        $operands = [];
        foreach ($node as $name => $child) {
            if ('arguments' === $name && ($child instanceof ArrayExpression || Node::class === $child::class)) {
                $operands = [...$operands, ...$this->readOperands($child)];
                continue;
            }

            $operand = $this->read($child);
            // a constant gives nothing, but an attribute can be read of what is first
            if ([] === $operands || Operation::SEQUENCE !== $operand->kind || [] !== $operand->operands) {
                $operands[] = $operand;
            }
        }

        return $operands;
    }

    /**
     * @param list<Operation> $operands
     */
    private static function getSequence(array $operands): Operation
    {
        // text, and a variable no arrow function is given, do nothing
        $hasArrow = [] !== array_filter($operands, static fn (Operation $operand): bool => Operation::ARROW === $operand->kind);
        $operands = array_values(array_filter($operands, static fn (Operation $operand): bool => match ($operand->kind) {
            Operation::SEQUENCE => [] !== $operand->operands,
            Operation::VARIABLE, Operation::UNKNOWN => $hasArrow,
            default => true,
        }));

        return 1 === \count($operands) && Operation::SEQUENCE === $operands[0]->kind ? $operands[0] : new Operation(Operation::SEQUENCE, $operands);
    }

    private function readSet(SetNode $node): Operation
    {
        // each name is given a value; Twig < 3.15 gives a single name the value itself rather than a list of it
        $values = $node->getNode('values');
        $values = $values instanceof AbstractExpression ? [$values] : iterator_to_array($values);
        $operands = [];
        foreach ($node->getNode('names') as $i => $name) {
            if (isset($values[$i])) {
                $operands[] = new Operation(Operation::SET, [$this->read($values[$i])], (string) $name->getAttribute('name'), flag: 0 < $this->conditionalDepth);
            }
        }

        return new Operation(Operation::SEQUENCE, $operands);
    }

    private function readInclude(string $templateName, ?Node $variables, bool $withContext): Operation
    {
        if ($withContext) {
            $this->includedTemplates[$templateName] = true;
        }

        return new Operation(Operation::INCLUDE, $this->readArguments($variables), $templateName, flag: $withContext);
    }

    /**
     * The values of the array $array, by key.
     *
     * @return list<Operation>
     */
    private function readArguments(?Node $array): array
    {
        if (!$array instanceof ArrayExpression) {
            return null === $array ? [] : [new Operation(Operation::SPREAD, [$this->read($array)])];
        }

        $arguments = [];
        $isSpread = false;
        foreach ($array->getKeyValuePairs() as ['key' => $key, 'value' => $value]) {
            // Twig < 3.17 marks the value rather than wrapping it
            if ($value instanceof SpreadUnary || ($value->hasAttribute('spread') && true === $value->getAttribute('spread'))) {
                $isSpread = true;
                $arguments[] = new Operation(Operation::SPREAD, [$this->read($value instanceof SpreadUnary ? $value->getNode('node') : $value)]);
                continue;
            }

            $name = $key instanceof ConstantExpression ? (string) $key->getAttribute('value') : null;
            // the items an array is made of before it shift its position
            $operands = [$this->read($value), ...$key instanceof ConstantExpression ? [] : [$this->read($key)]];
            $arguments[] = new Operation(Operation::ARGUMENT, $operands, $isSpread && null !== $name && ctype_digit($name) ? null : $name);
        }

        return $arguments;
    }

    /**
     * What an expression of the template other than a variable or an attribute gives: for a condition, what its branches
     * give, for a filter or a function of Twig giving back what it is given, or items of it, these, and for another one
     * what its PHP callable is declared to return. A literal, an operation or a test gives a string, a number or a
     * boolean.
     */
    private function readExpression(AbstractExpression $expression): Operation
    {
        if ($expression instanceof ArrayExpression) {
            return new Operation(Operation::ARRAY, $this->readArguments($expression));
        }

        // `a ? b : c`, `a ?: b` and `a ?? b`, whose branches Twig >= 3.17 names left and right
        foreach ([['expr1', 'expr2', 'expr3'], ['test', 'left', 'right']] as [$condition, $left, $right]) {
            if ($expression->hasNode($left) && $expression->hasNode($right) && $expression->hasNode($condition)) {
                return new Operation(Operation::UNION, [
                    self::getSequence([$this->read($expression->getNode($condition))]),
                    $this->read($expression->getNode($left)),
                    $this->read($expression->getNode($right)),
                ]);
            }
        }

        if ($expression instanceof FilterExpression || ($expression instanceof FunctionExpression && 'include' !== $expression->getAttribute('name'))) {
            return $this->readCall($expression);
        }

        $isTwig = str_starts_with($expression::class, 'Twig\\');

        return $isTwig ? self::getSequence($this->readOperands($expression)) : new Operation(Operation::UNION, [...$this->readOperands($expression), new Operation(Operation::UNKNOWN)]);
    }

    private function readCall(FilterExpression|FunctionExpression $expression): Operation
    {
        $isFilter = $expression instanceof FilterExpression;
        $column = $isFilter ? self::getArgument($expression, 0, 'name') : null;
        $name = $isFilter ? Context::getFilterName($expression) : (string) $expression->getAttribute('name');
        $arguments = $expression->hasNode('arguments') ? array_map($this->read(...), iterator_to_array($expression->getNode('arguments'))) : [];
        $value = $isFilter ? $this->read($expression->getNode('node')) : null;
        $operands = [...null === $value ? [] : [$value], ...array_values($arguments)];

        $twigCallable = $expression->hasAttribute('twig_callable') ? $expression->getAttribute('twig_callable') : null;
        $twigCallable = $twigCallable instanceof TwigFilter || $twigCallable instanceof TwigFunction ? $twigCallable : null;
        $callable = $twigCallable?->getCallable();
        $call = new Operation(Operation::CALL, $operands, $name, callable: $twigCallable);
        $isCore = \is_array($callable) && \in_array($callable[0], [CoreExtension::class, EscaperExtension::class], true);
        if (!$isCore && ($isFilter ? !\in_array($name, ['default', 'raw', 'escape', 'e'], true) : !\in_array($callable, ['min', 'max'], true))) {
            return $call;
        }

        $item = static fn (Operation $value): Operation => new Operation(Operation::ITEMS, [$value]);
        $array = static fn (Operation ...$values): Operation => new Operation(Operation::ARRAY, array_map(
            static fn (Operation $value): Operation => new Operation(Operation::ARGUMENT, [$value]),
            array_values($values),
        ));
        if (null === $value) {
            return match ($name) {
                // an item of their first argument
                'cycle', 'random' => [] === $operands
                    ? $call
                    : new Operation(Operation::UNION, [$item($operands[0]), self::getSequence(\array_slice($operands, 1))]),
                // an item of their single argument, or one of their arguments
                'min', 'max' => 1 === \count($operands) ? $item($operands[0]) : new Operation(Operation::UNION, $operands),
                default => $call,
            };
        }

        $argument = $arguments['arrow'] ?? $arguments['0'] ?? null;
        $isArrow = null !== $argument && Operation::ARROW === $argument->kind;
        $fill = 'batch' === $name ? $arguments['fill'] ?? $arguments['1'] ?? null : null;

        $result = match ($name) {
            'raw' => $value,
            'default' => new Operation(Operation::UNION, $operands),
            // the keys are kept
            'filter', 'sort' => $isArrow ? new Operation(Operation::MAP, [$value, $argument], $name) : $value,
            'find' => $isArrow ? new Operation(Operation::MAP, [$value, $argument], $name) : $item($value),
            'first', 'last' => $item($value),
            'reverse', 'shuffle', 'slice' => $array($item($value)),
            'merge' => new Operation(Operation::ARRAY, array_map(static fn (Operation $operand): Operation => new Operation(Operation::SPREAD, [$operand]), $operands)),
            'batch' => $array($array(...[$item($value), ...null === $fill ? [] : [$fill]])),
            'map' => $isArrow ? $array(new Operation(Operation::MAP, [$value, $argument], $name)) : $array(new Operation(Operation::UNION, [...$operands, new Operation(Operation::UNKNOWN)])),
            'reduce' => $isArrow
                ? new Operation(Operation::MAP, [$value, $argument, $arguments['initial'] ?? $arguments['1'] ?? self::getSequence([])], $name)
                : $call,
            // the analysis only tells the name of a literal column
            'column' => $array(new Operation(Operation::ATTRIBUTE, [$item($value)], $column instanceof ConstantExpression ? self::escapeAttributeName((string) $column->getAttribute('value')) : self::ANY_ATTRIBUTE)),
            'keys', 'split', 'escape', 'e' => self::getSequence($operands),
            default => $call,
        };

        // what the other arguments read is read too
        $others = self::getSequence(array_values(array_filter($arguments, static fn (Operation $argument): bool => Operation::ARROW !== $argument->kind && $argument !== $fill)));

        return [] === $others->operands
            || \in_array($result, [$call, $value], true)
            || \in_array($name, ['default', 'merge', 'keys', 'split', 'escape', 'e'], true)
            || ('reduce' === $name && $isArrow)
            ? $result
            : new Operation(Operation::UNION, [$others, $result]);
    }

    /**
     * @return list<Operation>
     */
    private function readMacroArguments(MacroReferenceExpression $call): array
    {
        $arguments = $call->getNode('arguments');
        $operands = [];
        $isSpread = false;
        foreach ($arguments instanceof ArrayExpression ? $arguments->getKeyValuePairs() : [] as ['key' => $key, 'value' => $value]) {
            // Twig < 3.17 marks the value rather than wrapping it
            if (!$value instanceof SpreadUnary && (!$value->hasAttribute('spread') || true !== $value->getAttribute('spread'))) {
                // Twig >= 3.15 gives positions as local variables
                $name = (string) ($key instanceof ConstantExpression ? $key->getAttribute('value') : $key->getAttribute('name'));
                $operands[] = new Operation(Operation::ARGUMENT, [$this->read($value)], $isSpread && ctype_digit($name) ? null : $name);
                continue;
            }

            $isSpread = true;
            // the items of an array unpacked into the arguments are arguments
            $array = $value instanceof SpreadUnary ? $value->getNode('node') : $value;
            $items = $array instanceof ArrayExpression
                ? array_map($this->read(...), array_column($array->getKeyValuePairs(), 'value'))
                : [new Operation(Operation::ITEMS, [$this->read($array)])];
            foreach ($items as $item) {
                $operands[] = new Operation(Operation::ARGUMENT, [$item]);
            }
        }

        return $operands;
    }

    /**
     * The templates whose macros the template $tree, $templateName, imports, by the variable it imports them as:
     * `m` for `{% import 'macros.html.twig' as m %}`, and for `{% from ... import show %}` the variable Twig gives
     * the calls of `show` (see getMacroImportKey()). `_self` is the template itself.
     *
     * @return array<string, string>
     */
    public static function getMacroImports(Node $tree, string $templateName): array
    {
        $imports = [];
        if ($tree instanceof ImportNode) {
            $template = $tree->getNode('expr');
            $variable = $tree->getNode('var');
            // Twig >= 3.15 assigns the variable of the template as a node of its own
            $variable = $variable->hasNode('var') ? $variable->getNode('var') : $variable;
            if ($template instanceof ConstantExpression && \is_string($template->getAttribute('value'))) {
                $imports[self::getMacroImportKey($variable)] = $template->getAttribute('value');
            } elseif ($template instanceof NameExpression && '_self' === $template->getAttribute('name')) {
                $imports[self::getMacroImportKey($variable)] = $templateName;
            }
        }

        foreach ($tree as $child) {
            $imports = [...$imports, ...self::getMacroImports($child, $templateName)];
        }

        return $imports;
    }

    /**
     * The key of the variable $variable a template imports macros as: its name, or for one Twig names when compiling
     * (that of a `from`), the node itself, which the calls of the macros share.
     */
    private static function getMacroImportKey(Node $variable): string
    {
        $name = $variable->hasAttribute('name') ? $variable->getAttribute('name') : null;

        return \is_string($name) ? 'name '.$name : 'node '.spl_object_id($variable);
    }

    /**
     * The names of the parameters of $macro.
     *
     * @return list<string>
     */
    public static function getMacroParameters(MacroNode $macro): array
    {
        $arguments = $macro->getNode('arguments');
        if ($arguments instanceof ArrayExpression) {
            return array_values(array_map(
                static function (array $pair): string {
                    $name = (string) $pair['key']->getAttribute('name');

                    // Twig prefixes the names it reserves, such as `context`
                    return str_starts_with($name, self::RESERVED_NAME_PREFIX) ? substr($name, \strlen(self::RESERVED_NAME_PREFIX)) : $name;
                },
                $arguments->getKeyValuePairs(),
            ));
        }

        // Twig < 3.15 gives the default values by name
        return array_map('strval', array_keys(iterator_to_array($arguments)));
    }

    /**
     * The template, and the macro of it, $call, made in the template $templateName importing $imports (see
     * getMacroImports()), calls by its name: one of the template itself (`_self`), or of a template it imports. Null
     * if the analysis can't tell which.
     *
     * @param array<string, string> $imports
     *
     * @return array{string, MacroNode}|null
     */
    public static function getCalledMacro(Environment $twig, MacroReferenceExpression $call, array $imports, string $templateName): ?array
    {
        $name = $call->getAttribute('name');
        $template = $call->getNode('template');
        $template = $template->hasAttribute('name') && '_self' === $template->getAttribute('name')
            ? $templateName
            : $imports[self::getMacroImportKey($template)] ?? null;
        if (null === $template || !\is_string($name)) {
            return null;
        }

        $macros = self::get($twig, $template)->macros;
        // older Twig versions name the macro called after the method it compiles to (`macro_name`)
        if (!isset($macros[$name]) && str_starts_with($name, 'macro_')) {
            $name = substr($name, \strlen('macro_'));
        }

        return isset($macros[$name]) ? [$template, $macros[$name]] : null;
    }

    /**
     * The template $node displays, the expression of the variables of `with` it gives it, and whether it gives it the
     * context of the template: one `include`, `include()` or `embed` include, or that the template extends. That of an
     * `embed` is the parent of $embeddedTemplate, the template it embeds. Null if $node displays none, or one only
     * known when rendering.
     *
     * @return array{string, Node|null, bool}|null
     */
    private static function getInclude(Node $node, ?ModuleNode $embeddedTemplate): ?array
    {
        $variables = null;
        $withContext = true;
        if ($node instanceof FunctionExpression) {
            $withContextArgument = self::getArgument($node, 2, 'with_context');
            $template = 'include' === $node->getAttribute('name') ? self::getArgument($node, 0, 'template') : null;
            $variables = self::getArgument($node, 1, 'variables');
            $withContext = !$withContextArgument instanceof ConstantExpression || false !== $withContextArgument->getAttribute('value');
        } elseif ($node instanceof ModuleNode) {
            // an embedded template displays its parent where its `embed` is
            $template = null === $node->getAttribute('index') && $node->hasNode('parent') ? $node->getNode('parent') : null;
        } elseif ($node instanceof IncludeNode) {
            $template = $node instanceof EmbedNode
                ? ($embeddedTemplate?->hasNode('parent') ? $embeddedTemplate->getNode('parent') : null)
                : $node->getNode('expr');
            $variables = $node->hasNode('variables') ? $node->getNode('variables') : null;
            $withContext = !$node->getAttribute('only');
        } else {
            $template = null;
        }

        return $template instanceof ConstantExpression && \is_string($template->getAttribute('value'))
            ? [$template->getAttribute('value'), $variables, $withContext]
            : null;
    }

    /**
     * The argument of $expression at $position, or named $name.
     */
    public static function getArgument(FilterExpression|FunctionExpression|TestExpression $expression, int $position, string $name): ?Node
    {
        if (!$expression->hasNode('arguments')) {
            return null;
        }

        $arguments = $expression->getNode('arguments');
        foreach ([(string) $position, $name] as $key) {
            if ($arguments->hasNode($key)) {
                return $arguments->getNode($key);
            }
        }

        return null;
    }
}
