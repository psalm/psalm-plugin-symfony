<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use PhpParser\Node as PhpNode;
use PhpParser\NodeTraverser as PhpNodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Context as PsalmContext;
use Psalm\Internal\Analyzer\FileAnalyzer;
use Psalm\Internal\Analyzer\FunctionLikeAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\Call\FunctionCallReturnTypeFetcher;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Internal\Codebase\InternalCallMapHandler;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\Codebase\TaintStore;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Internal\MethodIdentifier;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\Internal\Type\TemplateInferredTypeReplacer;
use Psalm\Internal\Type\TemplateResult;
use Psalm\Internal\Type\TypeExpander;
use Psalm\Plugin\EventHandler\Event\AddRemoveTaintsEvent;
use Psalm\Storage\FunctionLikeStorage;
use Psalm\Storage\MethodStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TClassStringMap;
use Psalm\Type\Atomic\TConditional;
use Psalm\Type\Atomic\TIterable;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\TaintKind;
use Psalm\Type\Union;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\CoreExtension;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Expression\ArrowFunctionExpression;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Expression\FunctionExpression;
use Twig\Node\Expression\GetAttrExpression;
use Twig\Node\Expression\MacroReferenceExpression;
use Twig\Node\Expression\NameExpression;
use Twig\Node\Expression\TestExpression;
use Twig\Node\Expression\VariadicExpression;
use Twig\Node\MacroNode;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Node\Nodes;
use Twig\Node\PrintNode;
use Twig\Source;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;
use Twig\Util\CallableArgumentsExtractor;

/**
 * @psalm-type IncludedVariables = array{
 *     keyed: array<array-key, list<DataFlowNode>>,
 *     unkeyed: list<DataFlowNode>,
 *     whole: list<DataFlowNode>,
 *     printed: array<array-key, list<DataFlowNode>>,
 * } the variables an include gives: the values of the keys of `with` by name, those of its keys the analysis can't
 *   tell, and the arrays it can't tell the keys of; and by name what printing those set to a variable gives (see
 *   taintPrintedVariable()), whose keyed values are then what the variable holds
 */
final class Context
{
    /** The prefix of the templates Psalm names the parameters a conditional type names by (see FunctionLikeDocblockScanner) */
    private const PARAMETER_TEMPLATE_PREFIX = 'TGeneratedFromParam';

    /** the filters returning an item of the array they are given */
    private const ITEM_FILTERS = ['first', 'last'];

    /**
     * The taints the builtin strategies of the `escape` filter remove (see getEscapeTaintDestination()). `html`,
     * `html_attr`, `html_attr_relaxed`, `js` and `css` encode every `<`, `>`, `&`, `"` and `'`: what they give can't
     * open a tag nor leave a quoted attribute, which is what Psalm's `html` and `has_quotes` stand for, and what it
     * removes for htmlspecialchars() with ENT_QUOTES. `url` is rawurlencode(), which Psalm says removes these and
     * `url_component` and `header`. None of them removes any other taint: the escaped value is still SQL, a shell
     * argument, a secret... Where in the markup the value is printed, the strategy may not be enough (`html` in a
     * `<script>`): PrintPosition adds the sinks of that position on the value before its escaping.
     */
    private const ESCAPING_STRATEGIES = [
        'html' => TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES,
        'html_attr' => TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES,
        'html_attr_relaxed' => TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES,
        'js' => TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES,
        'css' => TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES,
        'url' => TaintKind::INPUT_HTML | TaintKind::INPUT_HAS_QUOTES | TaintKind::INPUT_URL_COMPONENT | TaintKind::INPUT_HEADER,
    ];

    /** @var array<string, list<list<array{string, FunctionLikeStorage}>|null>>|null strategy ('' for a strategy whose name the analysis can't tell) => the PHP callables of each escaper registered for it, null for one the analysis can't find (see getEscapers()) */
    private static $escapers;

    /** @var array<string, DataFlowNode> the node of the first read of each variable of the context of the template */
    private $unassignedVariables = [];

    /** @var array<string, DataFlowNode> the node of the first print of each variable of the context of the template (see getPrintedVariable()) */
    private $unassignedStrings = [];

    /** @var array<string, non-empty-list<DataFlowNode>> the nodes of the values a variable set by the template can have */
    private $localVariables = [];

    /** @var array<string, non-empty-list<DataFlowNode>> the nodes of what printing a variable set by the template can give, for one set to a variable (see getPrintedVariable()) */
    private $localStrings = [];

    /** @var Source */
    private $sourceContext;

    /** @var TaintFlowGraph */
    private $taint;

    /** @var array<DataFlowNode> */
    private $parentNodes = [];

    /** @var Environment */
    private $twig;

    /** @var Codebase|null */
    private $codebase;

    /** @var FileAnalyzer|null the analyzer of the template, the source of the calls the plugins handling taints are given (see getPluginTaints()) */
    private $fileAnalyzer;

    /** @var PsalmContext|null the context of the calls the plugins handling taints are given (see getPluginTaints()) */
    private $psalmContext;

    /** @var int how many `if` and `for` the analysis is in, whose body may not run */
    private $conditionalDepth = 0;

    /** @var list<array<string, array{non-empty-list<DataFlowNode>|null, non-empty-list<DataFlowNode>|null}>> the values, and what printing them gives, the targets of the loops the analysis is in had before them */
    private $loopTargets = [];

    /** @var list<array{array<string, non-empty-list<DataFlowNode>>, array<string, non-empty-list<DataFlowNode>>, bool}> the values, what printing them gives, and whether the scope was isolated before each `with` the analysis is in */
    private array $withScopes = [];

    /** whether the current `with` or `embed` scope is isolated (`only`) and does not see outer template variables */
    private bool $isolatedScope = false;

    /** @var array<string, DataFlowNode> the nodes of the template, by Twig node and label */
    private $nodes = [];

    /** @var array<string, int> how many nodes of the template have a label, by line */
    private $labelCounts = [];

    /** @var list<int>|null the offset at which each line of the template starts */
    private $lineOffsets;

    /** @var \WeakMap<Node, int>|null the offset in its line of each call specialized to its location */
    private ?\WeakMap $callOffsets = null;

    /** @var array<int, int> the number of calls given an offset on each line */
    private array $callsOnLine = [];

    /** @var array<string, string> the templates whose macros the template imports, by the variable it imports them as (see TemplateReads::getMacroImports()) */
    private $macroImports = [];

    /** @var \WeakMap<GetAttrExpression, string>|null what tells each attribute the template reads from the others (see TemplateReads::getAttributeIds()) */
    private ?\WeakMap $attributeIds = null;

    /** @var array<string, true> the nodes, by id, of what calls of macros give: markup, which autoescaping outputs as is */
    private $markups = [];

    /**
     * The variables, what printing them gives, the output, the conditional depth and
     * the loop targets of the template, while in a macro.
     *
     * @var array{array<string, non-empty-list<DataFlowNode>>, array<string, non-empty-list<DataFlowNode>>, array<DataFlowNode>, int, list<array<string, array{non-empty-list<DataFlowNode>|null, non-empty-list<DataFlowNode>|null}>>}|null
     */
    private $templateScope;

    /**
     * @psalm-capabilities read-props
     */
    public function __construct(Source $sourceContext, TaintFlowGraph $taint, Environment $twig, ?Codebase $codebase = null, ?FileAnalyzer $fileAnalyzer = null, ?PsalmContext $psalmContext = null)
    {
        $this->sourceContext = $sourceContext;
        $this->taint = $taint;
        $this->twig = $twig;
        $this->codebase = $codebase;
        $this->fileAnalyzer = $fileAnalyzer;
        $this->psalmContext = $psalmContext;
    }

    public function addSink(Node $node, DataFlowNode $source): void
    {
        $sinkName = 'twig_unknown';
        if ($node instanceof PrintNode) {
            $sinkName = 'twig_print';
        }

        $sink = $this->getNode($node, $sinkName);

        $this->taint->addPath($source, $sink, 'arg');
        $this->parentNodes[] = $sink;
    }

    /**
     * Makes $node a sink of $taints for what it prints, from $sources: where in the markup it prints its value, escaping
     * the value for HTML text isn't enough (see PrintPosition). The sink is reported at the line of $node.
     *
     * After a scheme running code, or text only known when rendering, in a URL, the value takes back the `url_scheme`
     * taint a start of its own removed, as a shadow (Psalm releases without these shadows don't remove it).
     *
     * @param list<DataFlowNode> $sources
     */
    public function addPositionSink(PrintNode $node, PrintPosition $position, array $sources, int $taints): void
    {
        // a node of the print's own: the sink sees the value once, however many nodes it comes from (a variable is both
        // an object and a string)
        $value = $this->getNode($node, 'twig_print_position', 'value');
        foreach ($sources as $source) {
            $this->taint->addPath($source, $value, 'arg');
        }

        $sink = $this->getNode($node, 'twig_print_position', 'sink')->setTaints($taints);
        $this->taint->addSink($sink);
        $shadow = TaintKind::class.'::SHADOW_URL_SCHEME';
        $restoredTaints = $position->isAfterUnknownScheme() && \defined($shadow) ? (int) \constant($shadow) : 0;
        $this->taint->addPath($value, $sink, 'arg', 0, 0, 0, $restoredTaints);
    }

    /**
     * Makes $output, a node whose taints are displayed, part of what the template outputs.
     *
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function addOutput(DataFlowNode $output): void
    {
        $this->parentNodes[] = $output;
    }

    /**
     * The nodes of the values the variable read by $expression can have, read both as an object and as a string (see
     * taintObjectVariable() and taintPrintedVariable()): what a filter, a function or a comparison reads of it.
     *
     * @return non-empty-list<DataFlowNode>
     */
    public function taintVariable(NameExpression $expression): array
    {
        $variableName = (string) $expression->getAttribute('name');
        $nodes = [];
        foreach ([...$this->getObjectVariable($variableName, $expression), ...$this->getPrintedVariable($variableName, $expression)] as $node) {
            $nodes[$node->id] = $node;
        }

        return array_values($nodes);
    }

    /**
     * The nodes of what the variable read by $expression holds, which its attributes are read from. For a variable of
     * the context, an integration giving apart what it gives as a string gives it what the variable holds (see
     * getForTemplateVariableObject()). A variable set to a variable, or looping over one, holds what that one holds,
     * or its items.
     *
     * @return non-empty-list<DataFlowNode>
     */
    public function taintObjectVariable(NameExpression $expression): array
    {
        return $this->getObjectVariable((string) $expression->getAttribute('name'), $expression);
    }

    /**
     * The nodes of what printing the variable read by $expression, as is or with `raw`, can give: what converting its
     * value to a string gives. For a variable of the context, an integration knowing what that gives (e.g. what the
     * __toString of an object returns, escaping what the object holds) gives it apart (see
     * getForTemplateVariableString()). A variable set to a variable, or looping over one, prints what that one prints,
     * or its items.
     *
     * @return non-empty-list<DataFlowNode>
     */
    public function taintPrintedVariable(NameExpression $expression): array
    {
        return $this->getPrintedVariable((string) $expression->getAttribute('name'), $expression);
    }

    /**
     * @return non-empty-list<DataFlowNode>
     */
    private function getObjectVariable(string $variableName, Node $expression): array
    {
        if (isset($this->localVariables[$variableName])) {
            return $this->localVariables[$variableName];
        }

        // a macro, or an isolated `with ... only`, only sees its own variables and globals, which the analysis doesn't know the values of
        return null === $this->templateScope && !$this->isolatedScope
            ? [$this->getContextVariable($variableName, $expression)]
            : [$this->getNode($expression, $variableName, 'global')];
    }

    /**
     * @return non-empty-list<DataFlowNode>
     */
    private function getPrintedVariable(string $variableName, Node $expression): array
    {
        if (isset($this->localVariables[$variableName])) {
            return $this->localStrings[$variableName] ?? $this->localVariables[$variableName];
        }

        // a macro, or an isolated `with ... only`, doesn't see the variables of the template (see getObjectVariable())
        return null === $this->templateScope && !$this->isolatedScope
            ? [$this->unassignedStrings[$variableName] ??= $this->getNode($expression, '(string) '.$variableName, 'read')]
            : $this->getObjectVariable($variableName, $expression);
    }

    /**
     * Whether $node is what a call of a macro gives, or the markup a variable is set to (see
     * taintAssignmentFromSources()): markup, which Twig's autoescaping outputs as is.
     *
     * @psalm-capabilities read-props
     */
    public function isMarkup(DataFlowNode $node): bool
    {
        return isset($this->markups[$node->id]);
    }

    /**
     * The node of what $expression gives from the properties and the methods of the objects it reads an attribute of: of
     * the classes of the values the template is given, and of what their attributes give (see TemplateEvaluator).
     */
    public function getObjectAttributeSource(GetAttrExpression $expression): DataFlowNode
    {
        $node = TemplateEvaluator::getAttributeNode($this->sourceContext->getName(), $this->getAttributeId($expression));
        $this->taint->addNode($node);

        return $node;
    }

    /**
     * Gives the name of the attribute $expression reads, only known when rendering, the taints of $sources: the magic
     * methods Twig may call for it take it.
     *
     * @param list<DataFlowNode> $sources
     */
    public function addAttributeNameSources(GetAttrExpression $expression, array $sources): void
    {
        $node = TemplateEvaluator::getAttributeNameNode($this->sourceContext->getName(), $this->getAttributeId($expression));
        $this->taint->addNode($node);
        foreach ($sources as $source) {
            $this->taint->addPath($source, $node, 'arg');
        }
    }

    private function getAttributeId(GetAttrExpression $expression): string
    {
        return $this->attributeIds[$expression] ?? throw new \LogicException('The attribute is not one of the template.');
    }

    /**
     * The node of what the filter, the function or the test $expression returns. Like a PHP call, the call goes through
     * the PHP callable Twig calls (see addCall()): its arguments flow into the parameters of the callable, where its
     * body takes them, and the return of the callable flows into the call. Its arguments are those Twig gives the
     * callable (see getCallArguments()).
     *
     * Where Psalm doesn't analyze the body of the callable (a library, a builtin, a stub, a callable the analysis
     * can't find), or the analysis can't tell which parameters the arguments are given to, what the call returns also
     * comes from each of the arguments of the template, without the taints the callable removes (see
     * getRemovedTaints()): what a body that isn't followed returns isn't lost.
     *
     * An arrow function among the arguments is analyzed as called by the callable (see callArrowArguments()), or as
     * the filters of Twig call it (see getArrowFilterTaintDestination()).
     *
     * @param \Closure(Node): list<DataFlowNode> $getSources the nodes the taints of an expression of the template come from
     */
    public function getCallTaintDestination(FilterExpression|FunctionExpression|TestExpression $expression, \Closure $getSources): DataFlowNode
    {
        $twigCallable = $this->getTwigCallable($expression);
        $arrowCall = null === $twigCallable ? null : $this->getArrowFilterTaintDestination($expression, $twigCallable, $getSources);
        if (null !== $arrowCall) {
            return $arrowCall;
        }

        $pathType = 'arg';
        if ($expression instanceof FilterExpression) {
            $name = self::getFilterName($expression);
            $label = 'filter_'.$name;
            // first and last return an item of the array they are given, not the array
            $pathType = \in_array($name, self::ITEM_FILTERS, true) ? 'arrayvalue-fetch' : 'arg';
        } else {
            $label = ($expression instanceof TestExpression ? 'test_' : 'function_').((string) $expression->getAttribute('name'));
        }

        $taintDestination = $this->getNode($expression, $label);
        // the arrow functions the call is given, called with its other arguments
        [$getSources, $arrowResults] = $this->callArrowArguments(self::getTemplateArguments($expression), $getSources);
        foreach ($arrowResults as $arrowResult) {
            $this->taint->addPath($arrowResult, $taintDestination, 'arg');
        }

        $codebase = $this->codebase;
        $targets = null === $codebase || null === $twigCallable ? [] : self::getCallableTargets($codebase, $twigCallable->getCallable(), $this->sourceContext->getPath());
        $arguments = null === $codebase || null === $twigCallable || [] === $targets ? null : $this->getCallArguments($expression, $twigCallable, $getSources);

        // the arguments of the template, where the analysis can't tell which parameters they are given to
        $templateArguments = null !== $arguments ? null : array_map(
            static fn (Node $argument): array => [
                $getSources($argument),
                $argument instanceof ConstantExpression ? self::getLiteralType($argument->getAttribute('value')) : null,
                $argument,
            ],
            self::getTemplateArguments($expression),
        );

        $isFollowed = null !== $arguments;
        // what all the function-likes it may call remove, and what any of them adds, with the plugins handling taints
        $removedTaints = [] === $targets ? 0 : -1;
        $addedTaints = 0;
        if (null !== $codebase) {
            foreach ($targets as [$casedId, $storage]) {
                $pluginTaints = $this->getPluginTaints($codebase, $expression, $casedId, $storage, $arguments ?? $templateArguments ?? []);
                $storageRemovedTaints = self::getRemovedTaints($codebase, $storage);
                $removedTaints &= $storageRemovedTaints | $pluginTaints[1];
                $addedTaints |= $pluginTaints[0];
                $isFollowed = $isFollowed && self::isBodyAnalyzed($codebase, $storage);

                if (null !== $arguments) {
                    $specialization = ObjectAttributes::getCallSpecialization($codebase, $this->taint, $storage, $this->getCallLocation($expression));
                    $this->addCall($codebase, $expression, $label, $casedId, $storage, $arguments, $taintDestination, $storageRemovedTaints, $specialization, pluginTaints: $pluginTaints);
                }
            }
        }

        if ($isFollowed) {
            return $taintDestination;
        }

        // the arguments of the template, but not those Twig adds: the context is only followed through a body
        $sources = [];
        foreach ($arguments ?? $templateArguments ?? [] as [$argumentSources, , $argument]) {
            $sources = [...$sources, ...(null === $argument ? [] : $argumentSources)];
        }

        foreach ($sources as $source) {
            $this->taint->addPath($source, $taintDestination, $pathType, $addedTaints, $removedTaints);
        }

        return $taintDestination;
    }

    /**
     * Calls the arrow functions among $arguments, those of a call of a PHP callable, as the callable may call them: with
     * any of the other arguments, the taints of $receiver, and the objects these hold, and their items (see
     * callArrow()). What they return may be returned by the callable: Psalm doesn't follow the calls of a closure
     * given to a body, so the caller links it to what the call returns. The arrow functions given to the filters of
     * Twig are called as they call them (see getArrowFilterTaintDestination()).
     *
     * @param list<Node>                         $arguments
     * @param \Closure(Node): list<DataFlowNode> $getSources
     * @param list<DataFlowNode>                 $receiver
     *
     * @return array{\Closure(Node): list<DataFlowNode>, list<DataFlowNode>} what gives the nodes of the arguments, of an
     *                                                                       arrow function what it returns, and these
     */
    public function callArrowArguments(array $arguments, \Closure $getSources, array $receiver = []): array
    {
        $arrows = array_values(array_filter($arguments, static fn (Node $argument): bool => $argument instanceof ArrowFunctionExpression));
        if ([] === $arrows) {
            return [$getSources, []];
        }

        $sources = [];
        $given = array_map(static fn (DataFlowNode $source): array => [$source, 'arg'], $receiver);
        foreach ($arguments as $argument) {
            if (!$argument instanceof ArrowFunctionExpression) {
                $sources[spl_object_id($argument)] = $argumentSources = $getSources($argument);
                foreach ($argumentSources as $source) {
                    $given[] = [$source, 'arg'];
                }
            }
        }

        $results = [];
        foreach ($arrows as $arrow) {
            $parameters = array_fill(0, \count($arrow->getNode('names')), $given);
            $results[] = $result = $this->callArrow($arrow, $parameters, $getSources)[0];
            $sources[spl_object_id($arrow)] = [$result];
        }

        return [
            static fn (Node $node): array => $sources[spl_object_id($node)] ?? $getSources($node),
            $results,
        ];
    }

    /**
     * Calls the arrow function $arrow, a template expression Twig compiles to a closure: its parameters take the nodes
     * $parameters gives each of them by position, through their paths, in its body only, which sees the variables of the
     * template too. Its body is analyzed as an expression of the template: the calls it makes go through their PHP
     * callables, and their sinks are reached.
     *
     * @param list<list<array{DataFlowNode, string}>> $parameters
     * @param \Closure(Node): list<DataFlowNode>      $getSources
     *
     * @return array{DataFlowNode, list<DataFlowNode>} the node of what it returns, and those of its parameters
     */
    public function callArrow(ArrowFunctionExpression $arrow, array $parameters, \Closure $getSources): array
    {
        $scope = [$this->localVariables, $this->localStrings];
        $parameterNodes = [];
        foreach (iterator_to_array($arrow->getNode('names'), false) as $position => $name) {
            $parameterName = (string) $name->getAttribute('name');
            $parameterNodes[] = $parameterNode = $this->getNode($name, $parameterName, 'arrow parameter');
            foreach ($parameters[$position] ?? [] as [$source, $pathType]) {
                $this->taint->addPath($source, $parameterNode, $pathType);
            }

            $this->localVariables[$parameterName] = [$parameterNode];
            unset($this->localStrings[$parameterName]);
        }

        $result = $this->getNode($arrow, 'arrow');
        foreach ($getSources($arrow->getNode('expr')) as $source) {
            $this->taint->addPath($source, $result, 'arg');
        }

        // the closure is given a copy of the context: what it sets doesn't outlive it
        [$this->localVariables, $this->localStrings] = $scope;

        return [$result, $parameterNodes];
    }

    /**
     * The node of what the call $expression of a filter of Twig calling the arrow function it is given, `map`,
     * `filter`, `find`, `sort` or `reduce`, returns, as Twig's CoreExtension calls it (see callArrow()):
     *  - `map` calls it with each item and key of the array it is given, and returns an array of what it returns,
     *    under the keys of the array;
     *  - `filter` and `find` call it with each item and key, `sort` with two items, and return items of the array;
     *  - `reduce` calls it with what it returned before (at first its initial value), each item and key, and returns
     *    what it returns last, or its initial value.
     * Null for another call, or one not given an arrow function: see getCallTaintDestination().
     *
     * @param \Closure(Node): list<DataFlowNode> $getSources
     */
    private function getArrowFilterTaintDestination(FilterExpression|FunctionExpression|TestExpression $expression, TwigFilter|TwigFunction|TwigTest $twigCallable, \Closure $getSources): ?DataFlowNode
    {
        $callable = $twigCallable->getCallable();
        // Twig < 3.9 names them as functions
        $filter = match (true) {
            \is_array($callable) && CoreExtension::class === $callable[0] && \is_string($callable[1]) => $callable[1],
            \is_string($callable) && str_starts_with($callable, 'twig_') => preg_replace('/^twig_(array_)?|_filter$/', '', $callable),
            default => null,
        };
        $arrow = TemplateReads::getArgument($expression, 0, 'arrow');
        if (!$expression instanceof FilterExpression || !\in_array($filter, ['map', 'filter', 'find', 'sort', 'reduce'], true) || !$arrow instanceof ArrowFunctionExpression) {
            return null;
        }

        $taintDestination = $this->getNode($expression, 'filter_'.self::getFilterName($expression));
        $array = $expression->getNode('node');
        $arraySources = $getSources($array);
        $items = array_map(static fn (DataFlowNode $source): array => [$source, 'arrayvalue-fetch'], $arraySources);
        $keys = array_map(static fn (DataFlowNode $source): array => [$source, 'arraykey-fetch'], $arraySources);

        $initial = 'reduce' === $filter ? TemplateReads::getArgument($expression, 1, 'initial') : null;
        $initialSources = null === $initial ? [] : $getSources($initial);
        $parameters = match ($filter) {
            'sort' => [$items, $items],
            'reduce' => [array_map(static fn (DataFlowNode $source): array => [$source, 'arg'], $initialSources), $items, $keys],
            default => [$items, $keys],
        };

        [$result, $parameterNodes] = $this->callArrow($arrow, $parameters, $getSources);

        if ('map' === $filter) {
            $keyNode = $this->getNode($expression, 'filter_map', 'keys');
            foreach ($arraySources as $source) {
                $this->taint->addPath($source, $keyNode, 'arraykey-fetch');
            }
            $this->taint->addPath($keyNode, $taintDestination, 'arraykey-assignment');
            $this->taint->addPath($result, $taintDestination, 'arrayvalue-assignment');
        } elseif ('reduce' === $filter) {
            // what it returns is given back to it
            if (isset($parameterNodes[0])) {
                $this->taint->addPath($result, $parameterNodes[0], 'arg');
            }
            $this->taint->addPath($result, $taintDestination, 'arg');
            foreach ($initialSources as $source) {
                $this->taint->addPath($source, $taintDestination, 'arg');
            }
        } else {
            foreach ($arraySources as $source) {
                $this->taint->addPath($source, $taintDestination, 'arg');
            }
        }

        return $taintDestination;
    }

    /**
     * The node of what the `escape` (or `e`) filter $expression returns: what it escapes, without the taints its
     * strategy removes.
     *
     * A builtin strategy removes the taints it encodes the characters of (see ESCAPING_STRATEGIES). A custom one calls
     * the escaper registered for it (`EscaperRuntime::setEscaper()`, or `EscaperExtension::setEscaper()` before Twig
     * 3.10), which the analysis finds in the PHP files Psalm scans (see getEscapers()): what it escapes and its other
     * arguments go into every parameter of the PHP callable, as Twig gives it the value, the charset and before 3.10
     * the environment, and come out through its body (see addCall()), or, for a callable whose body Psalm doesn't
     * analyze, as is, without the taints it says it escapes. A strategy whose escaper the analysis can't find, or
     * whose name is only known when rendering, removes nothing.
     *
     * @param \Closure(Node): list<DataFlowNode> $getSources
     */
    public function getEscapeTaintDestination(FilterExpression $expression, \Closure $getSources): DataFlowNode
    {
        $label = 'filter_'.self::getFilterName($expression);
        $taintDestination = $this->getNode($expression, $label);
        $strategy = TemplateReads::getArgument($expression, 0, 'strategy');
        $strategyName = null === $strategy ? 'html' : ($strategy instanceof ConstantExpression ? $strategy->getAttribute('value') : null);

        $value = $expression->getNode('node');
        $valueSources = $getSources($value);
        // the charset, ... a custom escaper is also given
        $sources = $valueSources;
        foreach (self::getTemplateArguments($expression) as $argument) {
            if ($argument !== $strategy && $argument !== $value) {
                $sources = [...$sources, ...$getSources($argument)];
            }
        }

        $removedTaints = \is_string($strategyName) ? self::ESCAPING_STRATEGIES[$strategyName] ?? null : null;
        if (null !== $removedTaints) {
            foreach ($valueSources as $source) {
                $this->taint->addPath($source, $taintDestination, 'arg', 0, $removedTaints);
            }

            return $taintDestination;
        }

        // what goes through the PHP callables of the escapers, or as is
        $codebase = $this->codebase;
        $registered = [];
        if (null !== $codebase && \is_string($strategyName)) {
            $escapers = self::getEscapers($codebase);
            $registered = [...$escapers[$strategyName] ?? [], ...$escapers[''] ?? []];
            $location = $this->getCallLocation($expression);
            foreach ($registered as $targets) {
                foreach ($targets ?? [] as [$casedId, $storage]) {
                    $arguments = array_fill(0, max(1, \count($storage->params)), [$sources, null, null]);
                    $pluginTaints = $this->getPluginTaints($codebase, $expression, $casedId, $storage, $arguments);
                    $storageRemovedTaints = self::getRemovedTaints($codebase, $storage);
                    $specialization = ObjectAttributes::getCallSpecialization($codebase, $this->taint, $storage, $location);
                    $this->addCall($codebase, $expression, $label, $casedId, $storage, $arguments, $taintDestination, $storageRemovedTaints, $specialization, pluginTaints: $pluginTaints);
                    if (!self::isBodyAnalyzed($codebase, $storage)) {
                        foreach ($sources as $source) {
                            $this->taint->addPath($source, $taintDestination, 'arg', $pluginTaints[0], $storageRemovedTaints | $pluginTaints[1]);
                        }
                    }
                }
            }
        }

        $isFollowed = [] !== $registered && !\in_array(null, $registered, true);
        if (!$isFollowed) {
            foreach ($sources as $source) {
                $this->taint->addPath($source, $taintDestination, 'arg');
            }
        }

        return $taintDestination;
    }

    /**
     * The escapers registered by the PHP files Psalm scans, of the project or of its libraries: by the name of their
     * strategy, or '' for a name the analysis can't tell, which may be any strategy, the function-likes of each
     * escaper (see getEscaperTargets()), null for one the analysis can't find. The calls of a method `setEscaper`
     * register them: the analysis doesn't tell the class of the object it is called on, so it takes those of any
     * class.
     *
     * @return array<string, list<list<array{string, FunctionLikeStorage}>|null>>
     */
    private static function getEscapers(Codebase $codebase): array
    {
        if (null !== self::$escapers) {
            return self::$escapers;
        }

        self::$escapers = [];
        $parser = (new ParserFactory())->createForHostVersion();
        foreach ($codebase->scanner->getScannedFiles() as $file => $_) {
            if (!str_ends_with(strtolower($file), '.php') || false === stripos($codebase->file_provider->getContents($file), 'setEscaper')) {
                continue;
            }

            try {
                $statements = $parser->parse($codebase->file_provider->getContents($file)) ?? [];
            } catch (\PhpParser\Error) {
                continue;
            }

            $visitor = new class extends NodeVisitorAbstract {
                /** @var list<array{PhpNode\Expr\MethodCall|PhpNode\Expr\NullsafeMethodCall|PhpNode\Expr\StaticCall, string|null}> the calls of `setEscaper`, and the class they are made in */
                public array $calls = [];

                /** @var list<string|null> the classes the visitor is in */
                private array $classes = [];

                /** @var int how many methods `setEscaper` the visitor is in */
                private int $forwarders = 0;

                #[\Override]
                public function enterNode(PhpNode $node): null
                {
                    if ($node instanceof PhpNode\Stmt\ClassLike) {
                        $this->classes[] = $node->namespacedName?->toString();
                    }

                    if ($node instanceof PhpNode\Stmt\ClassMethod && 'setescaper' === $node->name->toLowerString()) {
                        ++$this->forwarders;
                    }

                    // a method `setEscaper` forwarding what it is given registers what its own calls give it
                    if (0 === $this->forwarders
                        && ($node instanceof PhpNode\Expr\MethodCall || $node instanceof PhpNode\Expr\NullsafeMethodCall || $node instanceof PhpNode\Expr\StaticCall)
                        && $node->name instanceof PhpNode\Identifier && 'setescaper' === $node->name->toLowerString()
                    ) {
                        $this->calls[] = [$node, [] === $this->classes ? null : $this->classes[\count($this->classes) - 1]];
                    }

                    return null;
                }

                #[\Override]
                public function leaveNode(PhpNode $node): null
                {
                    if ($node instanceof PhpNode\Stmt\ClassLike) {
                        array_pop($this->classes);
                    }

                    if ($node instanceof PhpNode\Stmt\ClassMethod && 'setescaper' === $node->name->toLowerString()) {
                        --$this->forwarders;
                    }

                    return null;
                }
            };
            (new PhpNodeTraverser(new NameResolver(), $visitor))->traverse($statements);

            foreach ($visitor->calls as [$call, $class]) {
                $strategy = self::getCallArgumentValue($call, 0, 'strategy');
                $callable = self::getCallArgumentValue($call, 1, 'callable');
                if (null === $strategy || null === $callable) {
                    continue;
                }

                $strategyName = $strategy instanceof PhpNode\Scalar\String_ ? $strategy->value : '';
                self::$escapers[$strategyName][] = self::getEscaperTargets($codebase, $file, $callable, $class);
            }
        }

        return self::$escapers;
    }

    /**
     * The value of the argument of the PHP call $call at $position, or named $name, null if it is unpacked.
     */
    private static function getCallArgumentValue(PhpNode\Expr\MethodCall|PhpNode\Expr\NullsafeMethodCall|PhpNode\Expr\StaticCall $call, int $position, string $name): ?PhpNode\Expr
    {
        if ($call->isFirstClassCallable()) {
            return null;
        }

        foreach ($call->getArgs() as $offset => $argument) {
            if ($argument->unpack) {
                return null;
            }

            if (null === $argument->name ? $offset === $position : $argument->name->toString() === $name) {
                return $argument->value;
            }
        }

        return null;
    }

    /**
     * The function-likes of the PHP callable $callable, an expression of the file $file in the class $class, with the
     * id their bodies key their nodes by (see getCallableTargets()): a closure, a first-class callable, a callable
     * array or string, or an invokable object it creates. Null if the analysis can't tell which.
     *
     * @return list<array{string, FunctionLikeStorage}>|null
     */
    private static function getEscaperTargets(Codebase $codebase, string $file, PhpNode\Expr $callable, ?string $class): ?array
    {
        if ($callable instanceof PhpNode\Expr\Closure || $callable instanceof PhpNode\Expr\ArrowFunction) {
            // the id Psalm gives the closure (see FunctionLikeNodeScanner)
            $id = strtolower($file).':'.$callable->getStartLine().':'.(int) $callable->getAttribute('startFilePos').':-:closure';
            try {
                $storage = $codebase->file_storage_provider->get($file)->functions[$id] ?? null;
            } catch (\InvalidArgumentException) {
                return null;
            }

            return null === $storage ? null : [[$id, $storage]];
        }

        $className = static fn (PhpNode $node): ?string => match (true) {
            $node instanceof PhpNode\Name => \in_array($node->toLowerString(), ['self', 'static'], true) ? $class : ('parent' === $node->toLowerString() ? null : $node->toString()),
            $node instanceof PhpNode\Expr\ClassConstFetch && $node->name instanceof PhpNode\Identifier && 'class' === $node->name->toLowerString() && $node->class instanceof PhpNode\Name => \in_array($node->class->toLowerString(), ['self', 'static'], true) ? $class : $node->class->toString(),
            $node instanceof PhpNode\Scalar\String_ => $node->value,
            $node instanceof PhpNode\Expr\Variable => 'this' === $node->name ? $class : null,
            $node instanceof PhpNode\Expr\New_ && $node->class instanceof PhpNode\Name => $node->class->toString(),
            default => null,
        };

        $function = null;
        $method = null;
        if ($callable instanceof PhpNode\Scalar\String_) {
            $method = str_contains($callable->value, '::') ? $callable->value : null;
            $function = null === $method ? $callable->value : null;
        } elseif ($callable instanceof PhpNode\Expr\Array_ && 2 === \count($callable->items)) {
            $methodName = $callable->items[1]->value;
            $callableClass = $className($callable->items[0]->value);
            $method = null === $callableClass || !$methodName instanceof PhpNode\Scalar\String_ ? null : $callableClass.'::'.$methodName->value;
        } elseif ($callable instanceof PhpNode\Expr\New_) {
            $callableClass = $className($callable);
            $method = null === $callableClass ? null : $callableClass.'::__invoke';
        } elseif ($callable instanceof PhpNode\Expr\FuncCall && $callable->isFirstClassCallable() && $callable->name instanceof PhpNode\Name) {
            // an unqualified name of a namespace may also be that of a global function
            $function = [$callable->name->getAttribute('namespacedName')?->toString() ?? $callable->name->toString(), $callable->name->toString()];
        } elseif (($callable instanceof PhpNode\Expr\StaticCall || $callable instanceof PhpNode\Expr\MethodCall || $callable instanceof PhpNode\Expr\NullsafeMethodCall)
            && $callable->isFirstClassCallable() && $callable->name instanceof PhpNode\Identifier
        ) {
            $callableClass = $className($callable instanceof PhpNode\Expr\StaticCall ? $callable->class : $callable->var);
            $method = null === $callableClass ? null : $callableClass.'::'.$callable->name->toString();
        }

        if (null !== $method) {
            $targets = self::getCallableTargets($codebase, $method);

            return [] === $targets ? null : $targets;
        }

        foreach (\is_string($function) ? [$function] : $function ?? [] as $functionName) {
            $functionId = strtolower(ltrim($functionName, '\\'));
            if ('' === $functionId) {
                continue;
            }

            $storage = self::getFunctionStorage($codebase, $functionId, $file);
            if (null !== $storage) {
                return [[$storage->cased_name ?? ltrim($functionName, '\\'), $storage]];
            }
        }

        return null;
    }

    /**
     * The expressions of the template a call of a filter, a function or a test is given: the value filtered or tested,
     * and its arguments.
     *
     * @return list<Node>
     */
    private static function getTemplateArguments(FilterExpression|FunctionExpression|TestExpression $expression): array
    {
        $arguments = $expression->hasNode('node') ? [$expression->getNode('node')] : [];
        foreach ($expression->hasNode('arguments') ? $expression->getNode('arguments') : [] as $argument) {
            $arguments[] = $argument;
        }

        return $arguments;
    }

    /**
     * The arguments Twig gives the PHP callable of the filter, the function or the test $expression, by position, as it
     * compiles the call (see Twig\Node\Expression\CallExpression::compileArguments()): those the options of the Twig
     * callable prepend, the charset, the environment, the context of the template (see getContextSources()) and
     * whether the template is sandboxed, then the parts of the name of the Twig callable matching its pattern, the
     * value filtered or tested, and the arguments of the template, by position or by name, with the default values of
     * the parameters left before an argument given by name. For each of them, the nodes of its taints, its type if it
     * is a literal (see getLiteralType()), and the expression of the template giving it, if any. Each of the arguments
     * given to a variadic PHP parameter is one of them. Null if the analysis can't tell which parameters they are
     * given to.
     *
     * @param \Closure(Node): list<DataFlowNode> $getSources
     *
     * @return list<array{list<DataFlowNode>, Union|null, Node|null}>|null
     */
    private function getCallArguments(FilterExpression|FunctionExpression|TestExpression $expression, TwigFilter|TwigFunction|TwigTest $twigCallable, \Closure $getSources): ?array
    {
        // Twig >= 3.15 deprecates instantiating Node
        $templateArguments = $expression->hasNode('arguments') ? $expression->getNode('arguments') : (class_exists(Nodes::class) ? new Nodes() : new Node());
        // Twig >= 3.12, whose TwigFilter, TwigFunction and TwigTest implement TwigCallableInterface
        if (class_exists(CallableArgumentsExtractor::class)) {
            try {
                /** @psalm-suppress InternalClass, InternalMethod Twig maps the arguments to the parameters with it */
                $templateArguments = (new CallableArgumentsExtractor($expression, $twigCallable))->extractArguments($templateArguments);
            } catch (Error|\LogicException|\ReflectionException) {
                // a call Twig doesn't compile
                return null;
            }
        } else {
            // Twig < 3.12 leaves named arguments to the compiler
            $positional = [];
            foreach ($templateArguments as $position => $argument) {
                if ((string) $position !== (string) \count($positional)) {
                    return null;
                }
                $positional[] = $argument;
            }
            $templateArguments = $positional;
        }

        $arguments = [];
        /** @psalm-suppress RedundantCondition Twig < 3.12 has no charset option, and < 3.25 no sandboxed one */
        $prepended = [
            method_exists($twigCallable, 'needsCharset') && $twigCallable->needsCharset(),
            $twigCallable->needsEnvironment(),
            $twigCallable->needsContext(),
            method_exists($twigCallable, 'needsIsSandboxed') && $twigCallable->needsIsSandboxed(),
        ];
        foreach ($prepended as $kind => $isPrepended) {
            if ($isPrepended) {
                $arguments[] = [2 === $kind ? $this->getContextSources($expression) : [], null, null];
            }
        }

        foreach ($twigCallable->getArguments() as $argument) {
            $arguments[] = [[], self::getLiteralType($argument), null];
        }

        foreach ([...($expression->hasNode('node') ? [$expression->getNode('node')] : []), ...$templateArguments] as $argument) {
            // the arguments a variadic PHP parameter is given, which Twig unpacks into it
            foreach ($argument instanceof VariadicExpression ? array_column($argument->getKeyValuePairs(), 'value') : [$argument] as $value) {
                $arguments[] = [
                    $getSources($value),
                    $value instanceof ConstantExpression ? self::getLiteralType($value->getAttribute('value')) : null,
                    $value,
                ];
            }
        }

        return $arguments;
    }

    /**
     * The nodes of the context of the template a PHP callable is given (`needs_context`): the variables the template
     * is rendered with (see getForTemplateContext()), the context the templates including it give it (see
     * getForTemplateIncludedContext()), the variables it reads from its context, and those it sets, each under the key
     * of its name. In a macro, the variables the macro sees.
     *
     * @return list<DataFlowNode>
     */
    private function getContextSources(Node $expression): array
    {
        $variables = $this->getNode($expression, 'context');
        $sources = [$variables];
        if (null === $this->templateScope) {
            $templateName = $this->sourceContext->getName();
            foreach ([self::getForTemplateContext($templateName), self::getForTemplateIncludedContext($templateName)] as $context) {
                $this->taint->addNode($context);
                $sources[] = $context;
            }

            foreach (TemplateReads::get($this->twig, $templateName)->getVariables() as $variableName) {
                $variable = self::getForTemplateVariable($templateName, $variableName);
                $this->taint->addNode($variable);
                $this->taint->addPath($variable, $variables, "arrayvalue-assignment-'".$variableName."'");
            }
        }

        foreach ($this->localVariables as $variableName => $values) {
            foreach ($values as $value) {
                $this->taint->addPath($value, $variables, "arrayvalue-assignment-'".$variableName."'");
            }
        }

        return $sources;
    }

    /**
     * The type of $value if it is a literal: a string, an integer, a float, a boolean or null.
     */
    private static function getLiteralType(mixed $value): ?Union
    {
        return match (true) {
            \is_string($value) => Type::getString($value),
            \is_int($value) => Type::getInt(false, $value),
            \is_float($value) => Type::getFloat($value),
            true === $value => Type::getTrue(),
            false === $value => Type::getFalse(),
            null === $value => Type::getNull(),
            default => null,
        };
    }

    /**
     * Makes the call $expression, labelled $label, of the function-like $storage, whose body keys its nodes by
     * $casedId, go through it as Psalm makes a PHP call of it (see ArgumentAnalyzer::processTaintedness() and
     * FunctionCallReturnTypeFetcher::taintReturnType()), specialized to $specialization if Psalm specializes its calls
     * (see getCallSpecialization()):
     *  - each of $arguments, by position (see getCallArguments()), flows into the node of the parameter taking it,
     *    which its body takes, and which is a sink of the taints its `@psalm-taint-sink` names, and a parameter whose
     *    sink is conditional (`@psalm-taint-sink (<conditional>) $param`) is a sink of the taints the literal arguments
     *    of the call resolve the condition to (see getTemplateResult());
     *  - what its body returns, its `@psalm-flow` from its parameters, its keyed stores (see addStoreFlows()) and its
     *    `@psalm-taint-source` flow into $taintDestination, without $removedTaints, nor those its conditional escapes
     *    (`@psalm-taint-escape (<conditional>)`) remove given the literal arguments of the call, and with the taints
     *    the plugins handling taints add to and remove from the PHP call, $pluginTaints (see getPluginTaints()).
     * `__call` ($isMagic) is given the arguments as the items of its second parameter.
     *
     * @param list<array{list<DataFlowNode>, Union|null, Node|null}> $arguments
     * @param array{int, int}                                        $pluginTaints
     */
    private function addCall(Codebase $codebase, Node $expression, string $label, string $casedId, FunctionLikeStorage $storage, array $arguments, DataFlowNode $taintDestination, int $removedTaints, ?CodeLocation $specialization, bool $isMagic = false, array $pluginTaints = [0, 0]): void
    {
        [$pluginAddedTaints, $pluginRemovedTaints] = $pluginTaints;
        $sources = array_column($arguments, 0);
        $templateResult = $isMagic ? new TemplateResult([], []) : self::getTemplateResult($storage, $arguments);
        $removedTaints |= $pluginRemovedTaints | FunctionCallReturnTypeFetcher::getConditionallyRemovedTaints($codebase, $storage, $templateResult);

        foreach ($sources as $offset => $argumentSources) {
            // __call is given the arguments as the items of its second parameter
            $parameter = $isMagic ? 1 : $offset;
            if (!isset($storage->params[$parameter]) && (end($storage->params) ?: null)?->is_variadic) {
                // one of the arguments a variadic parameter takes
                $parameter = \count($storage->params) - 1;
            }

            $parameterStorage = $storage->params[$parameter] ?? null;
            if (null === $parameterStorage) {
                // an argument no parameter takes
                continue;
            }

            $parameterNode = DataFlowNode::getForMethodArgument($casedId, $parameter, $storage, $specialization);
            $this->taint->addNode($parameterNode);
            if (0 !== $parameterStorage->sinks) {
                $this->taint->addSink($parameterNode);
            }

            // a node of the call's own, as for a PHP call: the sinks of the parameter see the argument once, however
            // many nodes it comes from (a variable is both an object and a string)
            $argumentNode = $this->getNode($expression, $label, 'argument '.$casedId.'#'.($offset + 1));
            foreach ($argumentSources as $source) {
                $this->taint->addPath($source, $argumentNode, 'arg');
            }
            $this->taint->addPath($argumentNode, $parameterNode, $isMagic ? 'arrayvalue-assignment' : 'arg');
        }

        foreach ($storage->conditional_taint_sinks as $sink) {
            $taints = self::getConditionalTaints(
                $codebase,
                TypeExpander::expandUnion($codebase, TemplateInferredTypeReplacer::replace($sink['type'], $templateResult, $codebase), null, null, null, true, true),
                $storage,
            );
            $sinkSources = $isMagic ? array_merge(...$sources) : self::getArgumentsOfParameter($storage, $sources, $sink['param']);
            if (0 === $taints || [] === $sinkSources) {
                continue;
            }

            $sinkNode = $this->getNode($expression, $label, 'conditional sink '.$casedId.'#'.($sink['param'] + 1))->setTaints($taints);
            $this->taint->addSink($sinkNode);
            foreach ($sinkSources as $source) {
                $this->taint->addPath($source, $sinkNode, 'arg');
            }
        }

        foreach ($storage->return_source_params as $offset => $pathType) {
            foreach ($isMagic ? [] : self::getArgumentsOfParameter($storage, $sources, $offset) as $source) {
                $this->taint->addPath($source, $taintDestination, $pathType, $storage->added_taints | $pluginAddedTaints, $removedTaints);
            }
        }

        $this->addStoreFlows($expression, $label, $casedId, $storage, $arguments, $taintDestination, $isMagic);

        $sourceTaints = (0 !== $storage->taint_source_types ? $storage->taint_source_types : $storage->added_taints) & ~$storage->removed_taints;
        if (0 !== $sourceTaints) {
            $source = $this->getNode($expression, $label, 'source '.$casedId)->setTaints($sourceTaints);
            $this->taint->addSource($source);
            $this->taint->addPath($source, $taintDestination, 'arg', $pluginAddedTaints, $pluginRemovedTaints);
        }

        $returnNode = DataFlowNode::getForMethodReturn($casedId, $storage, $specialization);
        $this->taint->addNode($returnNode);
        $this->taint->addPath($returnNode, $taintDestination, 'arg', $pluginAddedTaints, $removedTaints);
    }

    /**
     * The taints the plugins handling taints (`AddTaintsInterface` and `RemoveTaintsInterface`) add to and remove from
     * what the call $expression of the template returns, as they do for the PHP call Twig makes of the function-like
     * $storage, `$casedId` (a function, `Class::method` or a closure), with $arguments by position (see
     * getCallArguments()). They are given that PHP call, at the line of the call in the template: a call of the
     * function, a static call of the method, a call of the method on a variable holding an object of its class, or a
     * call of a variable holding the closure. Each argument is a literal for a literal argument, else a variable, and
     * the type the call gives it, which a plugin reads from its statements source, holds the nodes of its taints.
     *
     * @param list<array{list<DataFlowNode>, Union|null, Node|null}> $arguments
     *
     * @return array{int, int} the taints added, and those removed
     */
    private function getPluginTaints(Codebase $codebase, Node $expression, string $casedId, FunctionLikeStorage $storage, array $arguments): array
    {
        if (null === $this->fileAnalyzer) {
            return [0, 0];
        }

        $location = $this->getCallLocation($expression);
        $attributes = [
            'startLine' => $expression->getTemplateLine(),
            'endLine' => $expression->getTemplateLine(),
            'startFilePos' => $location->raw_file_start,
            'endFilePos' => $location->raw_file_end,
        ];
        $nodeData = new NodeDataProvider();

        $args = [];
        foreach ($arguments as $offset => [$sources, $type]) {
            $value = null === $type ? null : self::getLiteralExpression($type, $attributes);
            $value ??= new PhpNode\Expr\Variable('argument'.($offset + 1), $attributes);
            $parentNodes = [];
            foreach ($sources as $source) {
                $parentNodes[$source->id] = $source;
            }
            $nodeData->setType($value, ($type ?? Type::getMixed())->setParentNodes($parentNodes));
            $args[] = new PhpNode\Arg($value, attributes: $attributes);
        }

        $parts = explode('::', $casedId, 2);
        if (str_ends_with($casedId, ':-:closure')) {
            $closure = new PhpNode\Expr\Variable('closure', $attributes);
            $nodeData->setType($closure, new Union([new TNamedObject('Closure')]));
            $call = new PhpNode\Expr\FuncCall($closure, $args, $attributes);
        } elseif (2 === \count($parts) && $storage instanceof MethodStorage) {
            [$class, $method] = $parts;
            $methodName = new PhpNode\Identifier($method, $attributes);
            if ($storage->is_static) {
                $call = new PhpNode\Expr\StaticCall(new PhpNode\Name\FullyQualified($class, $attributes), $methodName, $args, $attributes);
            } else {
                $object = new PhpNode\Expr\Variable('object', $attributes);
                $nodeData->setType($object, new Union([new TNamedObject($class)]));
                $call = new PhpNode\Expr\MethodCall($object, $methodName, $args, $attributes);
            }
        } else {
            $call = new PhpNode\Expr\FuncCall(new PhpNode\Name\FullyQualified($casedId, $attributes), $args, $attributes);
        }

        $event = new AddRemoveTaintsEvent(
            $call,
            $this->psalmContext ?? new PsalmContext(),
            new StatementsAnalyzer($this->fileAnalyzer, $nodeData, true),
            $codebase,
        );
        $dispatcher = $codebase->config->eventDispatcher;

        return [$dispatcher->dispatchAddTaints($event), $dispatcher->dispatchRemoveTaints($event)];
    }

    /**
     * The PHP expression of the literal type $type (see getLiteralType()), with the attributes $attributes.
     *
     * @param array<string, mixed> $attributes
     */
    private static function getLiteralExpression(Union $type, array $attributes): ?PhpNode\Expr
    {
        return match (true) {
            $type->isSingleStringLiteral() => new PhpNode\Scalar\String_($type->getSingleStringLiteral()->value, $attributes),
            $type->isSingleIntLiteral() => new PhpNode\Scalar\Int_($type->getSingleIntLiteral()->value, $attributes),
            $type->isSingleFloatLiteral() => new PhpNode\Scalar\Float_($type->getSingleFloatLiteral()->value, $attributes),
            $type->isTrue() => new PhpNode\Expr\ConstFetch(new PhpNode\Name('true', $attributes), $attributes),
            $type->isFalse() => new PhpNode\Expr\ConstFetch(new PhpNode\Name('false', $attributes), $attributes),
            $type->isNull() => new PhpNode\Expr\ConstFetch(new PhpNode\Name('null', $attributes), $attributes),
            default => null,
        };
    }

    /**
     * The types of the literal arguments of a call (see getCallArguments()), or the default values of the parameters
     * not given one, as the lower bounds of the templates Psalm names the parameters of $storage by in its conditional
     * types (`TGeneratedFromParam0`), as Psalm resolves them for a PHP call (see ConditionalTaintSinks). A parameter
     * given an argument that isn't a literal has none: a condition on it isn't resolved.
     *
     * @param list<array{list<DataFlowNode>, Union|null, Node|null}> $arguments
     */
    private static function getTemplateResult(FunctionLikeStorage $storage, array $arguments): TemplateResult
    {
        $bounds = [];
        foreach ($storage->template_types ?? [] as $templateName => $templateBounds) {
            if (!str_starts_with($templateName, self::PARAMETER_TEMPLATE_PREFIX)) {
                continue;
            }

            $offset = (int) substr($templateName, \strlen(self::PARAMETER_TEMPLATE_PREFIX));
            $parameter = $storage->params[$offset] ?? null;
            if (null === $parameter || $parameter->is_variadic) {
                continue;
            }

            $type = isset($arguments[$offset])
                ? $arguments[$offset][1]
                : ($parameter->default_type instanceof Union ? $parameter->default_type : null);
            if (null === $type) {
                continue;
            }

            foreach ($templateBounds as $definingClass => $_) {
                $bounds[$templateName][$definingClass] = $type;
            }
        }

        return new TemplateResult([], $bounds);
    }

    /**
     * The taints the literal strings of $type name, in both branches of a conditional type left unresolved.
     */
    private static function getConditionalTaints(Codebase $codebase, Union $type, FunctionLikeStorage $storage): int
    {
        $taints = 0;
        foreach ($type->getAtomicTypes() as $atomic) {
            if ($atomic instanceof TConditional) {
                $taints |= self::getConditionalTaints($codebase, $atomic->if_type, $storage);
                $taints |= self::getConditionalTaints($codebase, $atomic->else_type, $storage);
            } elseif ($atomic instanceof TLiteralString) {
                $taints |= $codebase->getOrRegisterTaint($atomic->value, $storage->location) ?? 0;
            }
        }

        return $taints;
    }

    /**
     * The node of what the method call $expression, `item.name(...)`, returns, given the nodes of each of its
     * arguments by position. Like a PHP call, the arguments flow into the parameters of every method Twig may call
     * and their returns into the call: the method `name`, `getName`, `isName` or `hasName` of any class. The template
     * doesn't tell the class of `item`, so these are the methods of every class. Like Psalm resolving a PHP call, the
     * call goes to `__call` only if no class has such a method: then to the `__call` of every class. As for a PHP
     * call, a method whose body isn't analyzed returns what its storage says (`@psalm-flow`, sources). Null if there
     * is no such method, if they are methods of unrelated classes (what one of them returns from what its object
     * holds would be taken by the calls on objects of all the others), or if there are more than MAX_CALLED_METHODS
     * (linking a call to the bodies of many classes makes the resolution of the taint graph explode): the call then
     * returns what it is given (of its receiver, see getReceiverTaintSources()). What the receiver holds, $receiver,
     * enters the body of a method of a class Psalm specializes by instance as the `$this` of the call (see
     * addReceiverToBody()), else comes into the call only for the methods whose PHP calls return what the object they
     * are called on holds (see getReceiverPath()); any other method returns what its object holds through its body.
     *
     * @param list<list<DataFlowNode>> $arguments
     * @param list<DataFlowNode>       $receiver
     */
    public function getMethodCallTaintDestination(GetAttrExpression $expression, string $name, array $arguments, array $receiver = []): ?DataFlowNode
    {
        $codebase = $this->codebase;
        if (null === $codebase) {
            return null;
        }

        $methods = $this->getCalledMethods($codebase, $name);
        if ([] === $methods || ObjectAttributes::MAX_CALLED_METHODS < \count($methods) || !self::isOneHierarchy($codebase, $methods)) {
            return null;
        }

        $taintDestination = $this->getNode($expression, 'method_'.$name);
        $location = $this->getCallLocation($expression);
        $callArguments = self::getMethodCallArguments($expression, $arguments);

        foreach ($methods as [$methodId, $storage, $className]) {
            $isMagic = '__call' === strtolower((string) $storage->cased_name);
            $pluginTaints = $this->getPluginTaints($codebase, $expression, $className.'::'.($isMagic ? $name : (string) $storage->cased_name), $storage, $callArguments);

            // like the PHP calls of a method specialized by call or by instance, the call only takes what its own
            // arguments give the body: what the object holds comes with the receiver
            $specialization = ObjectAttributes::getCallSpecialization($codebase, $this->taint, $storage, $location);

            $receiverPath = [] === $receiver || (null !== $specialization && $this->addReceiverToBody($codebase, $className, $storage, $receiver, $specialization))
                ? null
                : self::getReceiverPath($codebase, $className, $storage, $expression);
            if (null !== $receiverPath) {
                $this->taint->addPath($this->addReceiverPath($codebase, $expression, $name, $methodId, $storage, $receiverPath, $receiver, $pluginTaints), $taintDestination, 'arg');
            }

            $removedTaints = $storage->removed_taints | ($storage->signature_return_type?->getTaintsToRemove($codebase->getInputTaints()) ?? 0);
            $this->addCall($codebase, $expression, 'method_'.$name, $methodId, $storage, $callArguments, $taintDestination, $removedTaints, $specialization, $isMagic, $pluginTaints);
        }

        return $taintDestination;
    }

    /**
     * The arguments of the method call $expression, `item.name(...)`, given the nodes of each of them by position, as
     * getCallArguments() gives those of a filter: with the expressions giving them, and their literal types, which
     * give the store keys of the call, the conditions it resolves, and the arguments of the PHP call the plugins
     * handling taints are given.
     *
     * @param list<list<DataFlowNode>> $arguments
     *
     * @return list<array{list<DataFlowNode>, Union|null, Node|null}>
     */
    private static function getMethodCallArguments(GetAttrExpression $expression, array $arguments): array
    {
        $callArguments = [];
        $values = $expression->hasNode('arguments') ? $expression->getNode('arguments') : null;
        $values = $values instanceof ArrayExpression ? array_column($values->getKeyValuePairs(), 'value') : [];
        foreach ($arguments as $offset => $sources) {
            $value = $values[$offset] ?? null;
            $callArguments[] = [$sources, $value instanceof ConstantExpression ? self::getLiteralType($value->getAttribute('value')) : null, $value];
        }

        return $callArguments;
    }

    /**
     * Makes the call $expression, labelled $label, of $storage, whose body keys its nodes by $casedId, store into and
     * read from the keyed stores its `@psalm-flow` annotations name, `($value) -> Store::$data[$key]` and
     * `Store::$data[$key] -> return`, as Psalm does for a PHP call (see TaintStore::taintCall()): under the key a
     * literal argument gives, else under any key (see getStoreNames()). `__call` is given the arguments as the items
     * of an array: each of them is stored under any key, and it reads any key.
     *
     * @param list<array{list<DataFlowNode>, Union|null, Node|null}> $arguments
     */
    private function addStoreFlows(Node $expression, string $label, string $casedId, FunctionLikeStorage $storage, array $arguments, DataFlowNode $taintDestination, bool $isMagic): void
    {
        $argumentSources = array_column($arguments, 0);
        foreach ($storage->taint_store_writes as $write) {
            $sources = [];
            foreach ($isMagic ? array_keys($argumentSources) : $write['params'] as $offset) {
                $sources = [...$sources, ...($isMagic ? $argumentSources[$offset] : self::getArgumentsOfParameter($storage, $argumentSources, $offset))];
            }

            if ([] === $sources) {
                continue;
            }

            $writeNode = $this->getNode($expression, $label, 'store write '.$casedId.' '.$write['store']);
            foreach ($sources as $source) {
                $this->taint->addPath($source, $writeNode, $write['path_type']);
            }

            $names = $isMagic ? [[false, '']] : self::getStoreNames($arguments, $write['key'], $write['is_list']);
            TaintStore::addWrite($this->taint, $write['store'], $names, $writeNode, $write['path_type']);
        }

        foreach ($storage->taint_store_reads as $read) {
            $readNode = $this->getNode($expression, $label, 'store read '.$casedId.' '.$read['store']);
            $names = $isMagic ? [[false, '']] : self::getStoreNames($arguments, $read['key'], $read['is_list']);
            TaintStore::addRead($this->taint, $read['store'], $names, $readNode, $read['path_type']);
            $this->taint->addPath($readNode, $taintDestination, 'arg');
        }
    }

    /**
     * The names of a keyed store the argument $key of a call, among $arguments (see getCallArguments()), gives, as
     * TaintStore::getNames() tells them for a PHP call: exact for a literal string or integer, or for each item of a
     * literal array of them if the argument is a list of keys ($isList), else any name.
     *
     * @param list<array{list<DataFlowNode>, Union|null, Node|null}> $arguments
     *
     * @return list<array{bool, string}>
     */
    private static function getStoreNames(array $arguments, ?int $key, bool $isList): array
    {
        $argument = null === $key ? null : $arguments[$key][2] ?? null;

        if ($isList) {
            $values = $argument instanceof ArrayExpression
                ? array_column($argument->getKeyValuePairs(), 'value')
                : null;
        } else {
            $values = null === $argument ? null : [$argument];
        }

        if (null === $values) {
            return [[false, '']];
        }

        $names = [];
        foreach ($values as $value) {
            $literal = $value instanceof ConstantExpression ? $value->getAttribute('value') : null;
            if (!\is_string($literal) && !\is_int($literal)) {
                return [[false, '']];
            }

            $names[] = [true, (string) $literal];
        }

        return $names;
    }

    /**
     * Whether the classes of $methods are one class and classes extending or implementing it: the methods are then a
     * method and its overrides, which an object of the class or of one of its descendants calls.
     *
     * @param non-empty-list<array{string, MethodStorage, string}> $methods
     *
     * @psalm-pure
     */
    private static function isOneHierarchy(Codebase $codebase, array $methods): bool
    {
        foreach ($methods as [, , $root]) {
            foreach ($methods as [, , $class]) {
                if ($class !== $root && !$codebase->classExtendsOrImplements($class, $root)) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }

    /**
     * The nodes of the arguments a parameter of $storage takes: those at its position, and after it if it is variadic.
     *
     * @param list<list<DataFlowNode>> $arguments
     *
     * @return list<DataFlowNode>
     *
     * @psalm-capabilities read-props
     */
    private static function getArgumentsOfParameter(FunctionLikeStorage $storage, array $arguments, int $offset): array
    {
        $sources = [];
        foreach ($arguments as $argumentOffset => $argumentSources) {
            if ($argumentOffset === $offset || ($argumentOffset > $offset && ($storage->params[$offset] ?? null)?->is_variadic)) {
                $sources = [...$sources, ...$argumentSources];
            }
        }

        return $sources;
    }

    /**
     * The nodes of what the method call $expression, `item.name(...)`, returns of what its receiver holds, the nodes
     * $receiver, where the analysis can't tell the methods it calls (see getMethodCallTaintDestination()): what the
     * PHP calls of each of them return of what the object they are called on holds: through the body of a method
     * of a class Psalm specializes by instance, which takes it as the `$this` of the call (see addReceiverToBody()),
     * else through its path (see getReceiverPath()), or all of it if no class has such a method. Any other method
     * returns what its object holds through its body, which the attributes of the objects of a variable of the
     * template give (see getObjectAttributeSource()).
     *
     * @param list<DataFlowNode>       $receiver
     * @param list<list<DataFlowNode>> $arguments the nodes of each of its arguments, by position
     *
     * @return list<DataFlowNode>
     */
    public function getReceiverTaintSources(GetAttrExpression $expression, string $name, array $receiver, array $arguments = []): array
    {
        $methods = null === $this->codebase ? [] : $this->getCalledMethods($this->codebase, $name);
        if (null === $this->codebase || [] === $methods || [] === $receiver) {
            return $receiver;
        }

        $sources = [];
        $location = $this->getCallLocation($expression);
        $callArguments = self::getMethodCallArguments($expression, $arguments);
        foreach ($methods as [$methodId, $method, $className]) {
            $isMagic = '__call' === strtolower((string) $method->cased_name);
            $pluginTaints = $this->getPluginTaints($this->codebase, $expression, $className.'::'.($isMagic ? $name : (string) $method->cased_name), $method, $callArguments);
            if ($this->addReceiverToBody($this->codebase, $className, $method, $receiver, $location)) {
                // what the body of the call specialized to its location returns of its own object
                $returnNode = DataFlowNode::getForMethodReturn($methodId, $method, $location);
                $this->taint->addNode($returnNode);
                $sources[] = $this->addReceiverPath($this->codebase, $expression, $name, $methodId, $method, 'arg', [$returnNode], $pluginTaints);
                continue;
            }

            $path = self::getReceiverPath($this->codebase, $className, $method, $expression);
            if (null !== $path) {
                $sources[] = $this->addReceiverPath($this->codebase, $expression, $name, $methodId, $method, $path, $receiver, $pluginTaints);
            }
        }

        return $sources;
    }

    /**
     * Makes what the receiver of a call of $method of the class $className holds, the nodes $receiver, enter its body
     * as its PHP calls do when Psalm specializes the class by instance: into the `$this` its body takes, specialized
     * to the call at $location, so that the call returns only what the body returns of it (see
     * DataFlowNode::getForMethodReturn()), as the PHP calls of the method do. False if Psalm doesn't analyze its body
     * so: a method of a class not specialized by instance, of a trait, static, or whose body isn't analyzed. False
     * too for a method of a class that is extended: its body, analyzed for the class, calls the methods of the class
     * on `$this`, which an object of a class extending it may override.
     *
     * @param list<DataFlowNode> $receiver
     */
    private function addReceiverToBody(Codebase $codebase, string $className, MethodStorage $method, array $receiver, CodeLocation $location): bool
    {
        $class = $codebase->classlike_storage_provider->get($className);
        $methodLocation = $method->location;
        if (!$class->specialize_instance || $class->is_trait || $method->is_static || !$method->specialize_call
            || (!$class->final && [] !== ObjectAttributes::getDescendants($className))
            || null === $methodLocation || !$codebase->config->isInProjectDirs($methodLocation->file_path)
        ) {
            return false;
        }

        // the node Psalm gives the `$this` of the body of a method whose calls it specializes, keyed by the class
        // analyzing it and the lowercase name of the method
        $thisNode = DataFlowNode::getForAssignment(
            '$this in '.$class->name.'::'.strtolower((string) $method->cased_name),
            $methodLocation,
            DataFlowNode::getSpecializationKey($location),
        );
        $this->taint->addNode($thisNode);
        foreach ($receiver as $source) {
            $this->taint->addPath($source, $thisNode, '=');
        }

        return true;
    }

    /**
     * Makes what $method, called by $methodId, returns of what its receiver holds, the nodes $receiver, flow through
     * $path into a node of its own for the method call $expression, `item.name(...)`, without the taints its return
     * type removes, and with those the plugins handling taints add to and remove from the PHP call, $pluginTaints
     * (see getPluginTaints()).
     *
     * @param list<DataFlowNode> $receiver
     * @param array{int, int}    $pluginTaints
     */
    private function addReceiverPath(Codebase $codebase, GetAttrExpression $expression, string $name, string $methodId, MethodStorage $method, string $path, array $receiver, array $pluginTaints): DataFlowNode
    {
        $node = $this->getNode($expression, 'method_'.$name, 'receiver '.$methodId);
        $removedTaints = $method->removed_taints | $pluginTaints[1] | ($method->signature_return_type?->getTaintsToRemove($codebase->getInputTaints()) ?? 0);
        foreach ($receiver as $source) {
            $this->taint->addPath($source, $node, $path, $pluginTaints[0], $removedTaints);
        }

        return $node;
    }

    /**
     * The path through which what the object a PHP call of $method of the class $className is called on holds flows
     * into what it returns, besides what its body returns of it. Null if it doesn't.
     *
     * For a class specialized by instance, or extended by one, all of it: the properties of each object hold its own
     * taints. For the methods of the builtin containers and of the classes extending them, like
     * ArrayObject::getArrayCopy() or ArrayObject::offsetGet(), and for those of a Generator, the path Psalm follows
     * (see Codebase::getReceiverTaintPath()): all of it, its items or keys, the item of the literal key the call of
     * $expression gives, or what a generator returns.
     */
    private static function getReceiverPath(Codebase $codebase, string $className, MethodStorage $method, ?GetAttrExpression $expression = null): ?string
    {
        $storage = $codebase->classlike_storage_provider->get($className);
        foreach ([$storage, ...ObjectAttributes::getDescendants($className)] as $class) {
            if ($class->specialize_instance) {
                return 'arg';
            }
        }

        return $codebase->getReceiverTaintPath(
            $storage->name.'::'.($method->cased_name ?? ''),
            null === $expression ? [] : self::getLiteralArgumentTypes($expression),
        );
    }

    /**
     * The types of the arguments of the method call $expression that are literal strings or integers, by position.
     *
     * @return array<int, Union>
     */
    private static function getLiteralArgumentTypes(GetAttrExpression $expression): array
    {
        $arguments = $expression->hasNode('arguments') ? $expression->getNode('arguments') : null;
        if (!$arguments instanceof ArrayExpression) {
            return [];
        }

        $types = [];
        foreach ($arguments->getKeyValuePairs() as $offset => ['value' => $value]) {
            $literal = $value instanceof ConstantExpression ? $value->getAttribute('value') : null;
            if (\is_int($literal)) {
                $types[$offset] = Type::getInt(false, $literal);
            } elseif (\is_string($literal)) {
                $types[$offset] = Type::getString($literal);
            }
        }

        return $types;
    }

    /**
     * The methods the method call `item.name(...)` may call: the method `name`, `getName`, `isName` or `hasName` of
     * any class, or else the `__call` of any class (see getMethodCallTaintDestination()), but for the classes of PHP's
     * extensions (`SoapClient`, `FFI`): Psalm knows them in every project, and a PHP call of theirs returns nothing of
     * what it is given, unless their stub says so.
     *
     * @return list<array{string, MethodStorage, string}>
     */
    private function getCalledMethods(Codebase $codebase, string $name): array
    {
        $methods = [];
        $methodsByName = ObjectAttributes::getMethodsByName($codebase);
        foreach ([$name, 'get'.$name, 'is'.$name, 'has'.$name] as $methodName) {
            $methods = [...$methods, ...$methodsByName[strtolower($methodName)] ?? []];
        }

        return [] !== $methods ? $methods : array_values(array_filter(
            $methodsByName['__call'] ?? [],
            static fn (array $method): bool => $codebase->classlike_storage_provider->get($method[2])->user_defined
                || [] !== $method[1]->return_source_params
                || 0 !== $method[1]->taint_source_types,
        ));
    }

    /**
     * The node of what is fetched from $taintSource: a key of it, or what looping over it gives.
     */
    public function getFetchDestination(DataFlowNode $taintSource, Node $expression, string $label, string $pathType): DataFlowNode
    {
        $taintDestination = $this->getNode($expression, 'fetch_'.$label);

        $this->taint->addPath($taintSource, $taintDestination, $pathType);

        return $taintDestination;
    }

    /**
     * The name of the filter $expression applies.
     */
    public static function getFilterName(FilterExpression $expression): string
    {
        $filter = $expression->getAttribute('twig_callable');
        if ($filter instanceof TwigFilter) {
            return $filter->getName();
        }

        // Twig < 3.12 doesn't give the filter
        return (string) $expression->getNode('filter')->getAttribute('value');
    }

    /**
     * The Twig filter or function $expression calls, as Twig resolves it: also when its name matches a pattern.
     */
    private function getTwigCallable(FilterExpression|FunctionExpression|TestExpression $expression): TwigFilter|TwigFunction|TwigTest|null
    {
        if ($expression->hasAttribute('twig_callable')) {
            /** @var TwigFilter|TwigFunction|TwigTest */
            return $expression->getAttribute('twig_callable');
        }

        // Twig < 3.12 leaves it to the compiler
        if ($expression instanceof FilterExpression) {
            /** @psalm-suppress InternalMethod */
            return $this->twig->getFilter(self::getFilterName($expression));
        }

        if ($expression instanceof TestExpression) {
            /** @psalm-suppress InternalMethod */
            return $this->twig->getTest((string) $expression->getAttribute('name'));
        }

        /** @psalm-suppress InternalMethod */
        return $this->twig->getFunction((string) $expression->getAttribute('name'));
    }

    /**
     * The taints a PHP callable, $storage, removes from what it returns: those its storage says it escapes
     * (`@psalm-taint-escape`), and those its return type cannot hold (native for a project callable).
     */
    private static function getRemovedTaints(Codebase $codebase, FunctionLikeStorage $storage): int
    {
        // the docblock of a project callable isn't checked against what it returns, unlike that of a library, which
        // Psalm types the calls of the library with
        $returnType = null !== $storage->location && $codebase->config->isInProjectDirs($storage->location->file_path)
            ? $storage->signature_return_type
            : $storage->return_type;

        return $storage->removed_taints | ($returnType?->getTaintsToRemove($codebase->getInputTaints()) ?? 0);
    }

    /**
     * Whether Psalm analyzes the body of $storage, which takes what its calls give its parameters and returns it: that
     * of a function, a method or a closure of the project, which has one.
     */
    private static function isBodyAnalyzed(Codebase $codebase, FunctionLikeStorage $storage): bool
    {
        return null !== $storage->location
            && $codebase->config->isInProjectDirs($storage->location->file_path)
            && !($storage instanceof MethodStorage && $storage->abstract);
    }

    /**
     * The function-likes Twig may call for the PHP callable of a filter, a function or a test, with the id their
     * bodies key their nodes by (see addCall()): a function, a method (of the class of the object of the callable,
     * whose body is that of the class declaring it, see FunctionLikeAnalyzer::getCasedBodyMethodId()), the `__invoke`
     * of an invokable object, or the closures declared at the line of a closure. None if the analysis can't find it.
     *
     * @param callable|array{0: class-string|object, 1: string}|string|null $callable
     * @param string|null                                                   $scannedFile a file Psalm scanned, in which a builtin without a stub is looked up
     *
     * @return list<array{string, FunctionLikeStorage}>
     */
    public static function getCallableTargets(Codebase $codebase, $callable, ?string $scannedFile = null): array
    {
        if ($callable instanceof \Closure) {
            $reflection = new \ReflectionFunction($callable);
            if (str_contains($reflection->getName(), '{closure')) {
                return self::getClosureTargets($codebase, $reflection);
            }

            // a first-class callable of a method, of the class of the object it is bound to, or of a function
            $object = $reflection->getClosureThis();
            $scope = null === $object ? $reflection->getClosureScopeClass()?->getName() : $object::class;
            $callable = null === $scope ? $reflection->getName() : [$scope, $reflection->getName()];
        } elseif (\is_object($callable)) {
            $callable = [$callable, '__invoke'];
        }

        if (\is_array($callable)) {
            $class = \is_object($callable[0]) ? $callable[0]::class : $callable[0];
            $callable = $class.'::'.$callable[1];
        }

        if (!\is_string($callable) || '' === $callable) {
            return [];
        }

        if (str_contains($callable, '::')) {
            if (!$codebase->methodExists($callable)) {
                return [];
            }

            $methodId = MethodIdentifier::wrap($callable);
            $declaringMethodId = $codebase->methods->getDeclaringMethodId($methodId);

            return null === $declaringMethodId ? [] : [[
                FunctionLikeAnalyzer::getCasedBodyMethodId($codebase, $methodId),
                $codebase->methods->getStorage($declaringMethodId),
            ]];
        }

        if (!\function_exists($callable)) {
            return [];
        }

        $reflection = new \ReflectionFunction($callable);
        $file = $reflection->getFileName();
        $storage = self::getFunctionStorage($codebase, strtolower($callable), false === $file ? $scannedFile : $file);

        return null === $storage ? [] : [[$reflection->getName(), $storage]];
    }

    /**
     * The storage of the function, looked up in $file: a builtin without a stub has the one of its call map entry,
     * which gives its sinks and flows.
     *
     * @param non-empty-lowercase-string $functionId
     */
    private static function getFunctionStorage(Codebase $codebase, string $functionId, ?string $file): ?FunctionLikeStorage
    {
        try {
            return null === $file
                ? $codebase->functions->getStorage(null, $functionId)
                : $codebase->functions->getStorage(null, $functionId, $file, $file);
        } catch (\UnexpectedValueException|\InvalidArgumentException) {
        }

        if (null === $file || !InternalCallMapHandler::inCallMap($functionId)) {
            return null;
        }

        try {
            return $codebase->functions->getStorageForSymbolLookup($functionId, $file);
        } catch (\UnexpectedValueException|\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The closures of the project declared at the line of the closure $reflection, which Psalm keys by their file, line
     * and offset (see ClosureAnalyzer::getClosureId()): reflection doesn't tell the offset, so all of them.
     *
     * @return list<array{string, FunctionLikeStorage}>
     */
    private static function getClosureTargets(Codebase $codebase, \ReflectionFunction $reflection): array
    {
        $file = $reflection->getFileName();
        $line = $reflection->getStartLine();
        if (false === $file || false === $line) {
            return [];
        }

        try {
            $functions = $codebase->file_storage_provider->get($file)->functions;
        } catch (\InvalidArgumentException) {
            return [];
        }

        $prefix = strtolower($file).':'.$line.':';
        $targets = [];
        foreach ($functions as $id => $storage) {
            if (str_starts_with($id, $prefix) && str_ends_with($id, ':-:closure')) {
                $targets[] = [$id, $storage];
            }
        }

        return $targets;
    }

    /**
     * Assigns $destinationVariable a value whose taints come from $sources, through a path of type $pathType. In the
     * body of an `if` or of a `for`, which may not run, the variable can also keep the value it had, unless $always.
     *
     * If $value, the value it is set to or loops over, is a variable, it takes apart what that one holds and what it prints
     * (see taintObjectVariable() and taintPrintedVariable()), rather than $sources; one looping over a variable, if
     * $isItem, takes the items of what that one holds.
     *
     * The markup the value gives, $markupSources (see isMarkup()), also flows into a node of its own, which holds
     * markup: autoescaping outputs it as is, and escapes the rest of the value.
     *
     * @param list<DataFlowNode> $sources
     * @param list<DataFlowNode> $markupSources
     */
    public function taintAssignmentFromSources(NameExpression $destinationVariable, array $sources, string $pathType = 'arg', bool $always = false, ?Node $value = null, bool $isItem = false, array $markupSources = []): void
    {
        /** @var string $destinationName */
        $destinationName = $destinationVariable->getAttribute('name');
        $taintDestination = $this->getNode($destinationVariable, $destinationName);

        $printed = null;
        if ($value instanceof NameExpression) {
            $sources = $this->taintObjectVariable($value);
            // the items of a variable are those of what it holds, which they print
            if (!$isItem) {
                $printed = $this->getNode($destinationVariable, '(string) '.$destinationName);
                foreach ($this->taintPrintedVariable($value) as $source) {
                    $this->taint->addPath($source, $printed, $pathType);
                }
            }
        }

        foreach ($sources as $source) {
            $this->taint->addPath($source, $taintDestination, $pathType);
        }

        $isConditional = 0 < $this->conditionalDepth && !$always;
        if ($isConditional) {
            $this->localStrings[$destinationName] = [...$this->taintPrintedVariable($destinationVariable), $printed ?? $taintDestination];
        } elseif (null !== $printed) {
            $this->localStrings[$destinationName] = [$printed];
        } else {
            unset($this->localStrings[$destinationName]);
        }

        $markup = [];
        if ([] !== $markupSources) {
            $markup = [$this->getNode($destinationVariable, $destinationName, 'markup')];
            $this->markups[$markup[0]->id] = true;
            foreach ($markupSources as $source) {
                $this->taint->addPath($source, $markup[0], $pathType);
            }
        }

        $this->localVariables[$destinationName] = $isConditional
            ? [...$this->taintObjectVariable($destinationVariable), $taintDestination, ...$markup]
            : [$taintDestination, ...$markup];
    }

    /**
     * Enters the body of $node, a `with`, or the blocks an `embed` overrides, which see the variables $variables (and
     * outer variables if $withContext), and whose assignments don't outlive it (see leaveWith()).
     *
     * @param IncludedVariables $variables
     */
    public function enterWith(Node $node, array $variables, bool $withContext = true): void
    {
        $this->withScopes[] = [$this->localVariables, $this->localStrings, $this->isolatedScope];
        if (!$withContext) {
            $this->localVariables = [];
            $this->localStrings = [];
            $this->isolatedScope = true;
        }

        foreach ($variables['keyed'] as $name => $sources) {
            $name = (string) $name;
            $this->localVariables[$name] = [$this->getWithVariable($node, $name, '', $sources)];
            unset($this->localStrings[$name]);
            if (isset($variables['printed'][$name])) {
                $this->localStrings[$name] = [$this->getWithVariable($node, $name, '(string) ', $variables['printed'][$name])];
            }
        }

        if ([] === $variables['unkeyed'] && [] === $variables['whole']) {
            return;
        }

        // any variable can be given by a key the analysis can't tell
        foreach (TemplateReads::get($this->twig, $this->sourceContext->getName())->getVariables() as $name) {
            $given = $this->getWithVariable($node, $name, 'any ', $variables['unkeyed']);
            foreach ($variables['whole'] as $source) {
                $this->taint->addPath($source, $given, "arrayvalue-fetch-'".$name."'");
            }
            $printed = $this->getPrintedVariable($name, $node);
            $this->localVariables[$name] = [...$this->getObjectVariable($name, $node), $given];
            $this->localStrings[$name] = [...$printed, $given];
        }
    }

    /**
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function leaveWith(): void
    {
        [$this->localVariables, $this->localStrings, $this->isolatedScope] = array_pop($this->withScopes) ?? [[], [], false];
    }

    /**
     * @param list<DataFlowNode> $sources
     */
    private function getWithVariable(Node $node, string $name, string $prefix, array $sources): DataFlowNode
    {
        $variable = $this->getNode($node, $prefix.$name, 'with');
        foreach ($sources as $source) {
            $this->taint->addPath($source, $variable, 'arg');
        }

        return $variable;
    }

    /**
     * Enters the body of an `if`, which may not run.
     *
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function enterConditional(): void
    {
        ++$this->conditionalDepth;
    }

    /**
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function leaveConditional(): void
    {
        --$this->conditionalDepth;
    }

    /**
     * Enters the body of a `for` whose targets are $targetNames: like Twig, the analysis gives them back their value
     * when leaving it (see leaveLoop()).
     *
     * @param list<string> $targetNames
     *
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function enterLoop(array $targetNames): void
    {
        $values = [];
        foreach ($targetNames as $targetName) {
            $values[$targetName] = [
                $this->localVariables[$targetName] ?? null,
                $this->localStrings[$targetName] ?? null,
            ];
        }

        $this->loopTargets[] = $values;
        $this->enterConditional();
    }

    /**
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    public function leaveLoop(): void
    {
        $this->leaveConditional();

        foreach (array_pop($this->loopTargets) ?? [] as $targetName => [$value, $strings]) {
            unset($this->localVariables[$targetName], $this->localStrings[$targetName]);
            if (null !== $value) {
                $this->localVariables[$targetName] = $value;
            }

            if (null !== $strings) {
                $this->localStrings[$targetName] = $strings;
            }
        }
    }

    /**
     * Reads the templates whose macros the template, $module, imports, and the attributes it reads.
     */
    public function setModule(ModuleNode $module): void
    {
        $this->macroImports = TemplateReads::getMacroImports($module, $this->sourceContext->getName());
        $this->attributeIds = TemplateReads::getAttributeIds($module);
    }

    /**
     * Enters the body of $macro, which only sees the arguments its calls give it (see callMacro()), and the objects
     * they hold. What it prints is what calling it outputs, rather than what the template outputs.
     */
    public function enterMacro(MacroNode $macro): void
    {
        $this->templateScope = [$this->localVariables, $this->localStrings, $this->parentNodes, $this->conditionalDepth, $this->loopTargets];

        $templateName = $this->sourceContext->getName();
        [$parameters, $varargs] = $this->getMacroParameters($templateName, $macro);
        $this->localVariables = array_map(static fn (DataFlowNode $parameter): array => [$parameter], $parameters);
        $this->localStrings = [];
        foreach ($parameters as $name => $_) {
            $this->localStrings[$name] = [$this->getMacroParameterString($templateName, $macro, $name)];
        }
        // the arguments the macro has no parameter for are in `varargs`, or in the variable it declares for them
        $variadicName = $macro->hasAttribute('variadic_name') ? $macro->getAttribute('variadic_name') : null;
        foreach (['varargs', ...(\is_string($variadicName) ? [$variadicName] : [])] as $name) {
            $this->localVariables[$name] = [$varargs];
        }
        $this->parentNodes = [];
        $this->conditionalDepth = 0;
        $this->loopTargets = [];
    }

    public function leaveMacro(MacroNode $macro): void
    {
        $output = self::getMacroOutput($this->taint, $this->sourceContext->getName(), $macro);
        foreach ($this->parentNodes as $source) {
            $this->taint->addPath($source, $output, 'arg');
        }

        if (null !== $this->templateScope) {
            [$this->localVariables, $this->localStrings, $this->parentNodes, $this->conditionalDepth, $this->loopTargets] = $this->templateScope;
            $this->templateScope = null;
        }
    }

    /**
     * Calls the macro $call calls, giving its parameters the taints of $arguments, the sources of each argument by
     * position or name (null for arguments unpacked into all of them). `varargs` holds the arguments the macro has no
     * parameter for. The parameter prints what the argument prints (see taintPrintedVariable()), the nodes of the last
     * element of the argument.
     *
     * @param list<array{int|string|null, list<DataFlowNode>, list<DataFlowNode>}> $arguments
     *
     * @return DataFlowNode|null the node of what the macro outputs, null if the analysis can't tell which macro it is
     */
    public function callMacro(MacroReferenceExpression $call, array $arguments): ?DataFlowNode
    {
        $called = TemplateReads::getCalledMacro($this->twig, $call, $this->macroImports, $this->sourceContext->getName());
        if (null === $called) {
            return null;
        }

        [$templateName, $macro] = $called;
        [$parameters, $varargs] = $this->getMacroParameters($templateName, $macro);
        $names = array_keys($parameters);
        foreach ($arguments as [$key, $sources, $printed]) {
            // the parameters the argument gives
            if (null === $key) {
                $given = $names;
            } elseif (\is_int($key)) {
                $given = isset($names[$key]) ? [$names[$key]] : [];
            } else {
                $given = isset($parameters[$key]) ? [$key] : [];
            }

            $destinations = array_map(static fn (string $name): DataFlowNode => $parameters[$name], $given);
            if (null === $key || [] === $given) {
                $destinations[] = $varargs;
            }

            foreach ($sources as $source) {
                foreach ($destinations as $destination) {
                    $this->taint->addPath($source, $destination, 'arg');
                }
            }

            foreach ($given as $name) {
                $string = $this->getMacroParameterString($templateName, $macro, $name);
                foreach ($printed as $source) {
                    $this->taint->addPath($source, $string, 'arg');
                }
            }
        }

        $output = self::getMacroOutput($this->taint, $templateName, $macro);
        $this->markups[$output->id] = true;

        return $output;
    }

    /**
     * What the names of the nodes of the parameter $name of $macro, of the template $templateName, start with.
     */
    private static function getMacroParameterBase(string $templateName, MacroNode $macro, string $name): string
    {
        return strtolower($templateName).'#_self.'.(string) $macro->getAttribute('name').'('.$name.')';
    }

    /**
     * The node of what $macro, of the template $templateName, outputs: what its calls, in any template, give.
     */
    private static function getMacroOutput(TaintFlowGraph $graph, string $templateName, MacroNode $macro): DataFlowNode
    {
        $output = DataFlowNode::getForPropertyFetch(strtolower($templateName).'#_self.'.(string) $macro->getAttribute('name').'()');
        $graph->addNode($output);

        return $output;
    }

    /**
     * The nodes of the parameters of $macro, of the template $templateName, by name, and of the arguments it has no
     * parameter for: the same for its calls in any template.
     *
     * @return array{array<string, DataFlowNode>, DataFlowNode}
     */
    private function getMacroParameters(string $templateName, MacroNode $macro): array
    {
        $parameters = [];
        foreach ([...TemplateReads::getMacroParameters($macro), 'varargs'] as $name) {
            $parameters[$name] = DataFlowNode::getForPropertyFetch(self::getMacroParameterBase($templateName, $macro, $name));
            $this->taint->addNode($parameters[$name]);
        }

        $varargs = $parameters['varargs'];
        unset($parameters['varargs']);

        return [$parameters, $varargs];
    }

    /**
     * The node of what printing the parameter $name of $macro, of the template $templateName, gives: what printing
     * the arguments its calls give it gives (see callMacro()).
     */
    private function getMacroParameterString(string $templateName, MacroNode $macro, string $name): DataFlowNode
    {
        $string = DataFlowNode::getForPropertyFetch(self::getMacroParameterBase($templateName, $macro, $name).'#string');
        $this->taint->addNode($string);

        return $string;
    }

    /**
     * Includes the template $includedTemplateName, giving each variable it reads from its context (see
     * TemplateReads::getVariables()) what $variables gives it, and if $withContext the variable of its name of this
     * template. Its attributes are those of what TemplateEvaluator gives it.
     *
     * The PHP callables needing the context in the included template are given the whole of it, whatever variables
     * the template reads (see getForTemplateIncludedContext()): if $withContext, the context of this template, as they
     * are given it here (see getContextSources()), and the variables of `with`.
     *
     * @param IncludedVariables $variables
     *
     * @return DataFlowNode the node of what the included template outputs
     */
    public function includeTemplate(Node $includeNode, string $includedTemplateName, array $variables, bool $withContext): DataFlowNode
    {
        foreach (TemplateReads::get($this->twig, $includedTemplateName)->getVariables() as $variableName) {
            $destination = self::getForTemplateVariable($includedTemplateName, $variableName);
            $this->taint->addNode($destination);

            // a key of `with` set to a variable gives apart what it holds and what it prints, as does the context
            $keyed = $variables['keyed'][$variableName] ?? [];
            $channels = isset($variables['printed'][$variableName]) ? [$keyed, $variables['printed'][$variableName]] : null;
            foreach ([...null === $channels ? $keyed : [], ...$variables['unkeyed']] as $source) {
                $this->taint->addPath($source, $destination, 'arg');
            }

            foreach ($variables['whole'] as $source) {
                $this->taint->addPath($source, $destination, "arrayvalue-fetch-'".$variableName."'");
            }

            if ($withContext && !isset($variables['keyed'][$variableName])) {
                $channels = [$this->getObjectVariable($variableName, $includeNode), $this->getPrintedVariable($variableName, $includeNode)];
            }

            if (null !== $channels) {
                // the included template reads what the variable holds and prints what it prints, as this one does
                $objectDestination = self::getForTemplateVariableObject($includedTemplateName, $variableName);
                $stringDestination = self::getForTemplateVariableString($includedTemplateName, $variableName);
                $this->taint->addNode($objectDestination);
                $this->taint->addNode($stringDestination);
                foreach ($channels[0] as $source) {
                    $this->taint->addPath($source, $objectDestination, 'arg');
                }

                foreach ($channels[1] as $source) {
                    $this->taint->addPath($source, $stringDestination, 'arg');
                }
            }
        }

        // the whole context, which the PHP callables needing it are given: that of this template unless `only`, with
        // the variables of `with`, under the keys of their names
        $includedContext = self::getForTemplateIncludedContext($includedTemplateName);
        $this->taint->addNode($includedContext);
        foreach ($withContext ? $this->getContextSources($includeNode) : [] as $source) {
            $this->taint->addPath($source, $includedContext, 'arg');
        }

        foreach ($variables['keyed'] as $variableName => $sources) {
            foreach ([...$sources, ...$variables['printed'][$variableName] ?? []] as $source) {
                $this->taint->addPath($source, $includedContext, "arrayvalue-assignment-'".$variableName."'");
            }
        }

        foreach ($variables['unkeyed'] as $source) {
            $this->taint->addPath($source, $includedContext, 'arrayvalue-assignment');
        }

        foreach ($variables['whole'] as $source) {
            $this->taint->addPath($source, $includedContext, 'arg');
        }

        $includedOutput = self::getForTemplate($includedTemplateName);
        $this->taint->addNode($includedOutput);

        return $includedOutput;
    }

    /**
     * Makes the variables the template reads from its context take the taints of the variables of their name given to
     * it, and of the keys of their name of the contexts the analysis can't tell the keys of. What it reads of what
     * they hold and what it prints of them also take apart the taints an integration gives what they hold and what
     * they give as strings (see getForTemplateVariableObject() and getForTemplateVariableString()).
     */
    public function taintUnassignedVariables(string $templateName): void
    {
        $context = self::getForTemplateContext($templateName);
        $this->taint->addNode($context);

        $reads = [];
        foreach ($this->unassignedVariables as $variableName => $read) {
            $reads[$variableName][] = [$read, self::getForTemplateVariableObject($templateName, $variableName)];
        }

        foreach ($this->unassignedStrings as $variableName => $read) {
            $reads[$variableName][] = [$read, self::getForTemplateVariableString($templateName, $variableName)];
        }

        foreach ($reads as $variableName => $variableReads) {
            $variable = self::getForTemplateVariable($templateName, $variableName);
            $this->taint->addNode($variable);
            $this->taint->addPath($context, $variable, "arrayvalue-fetch-'".$variableName."'");

            foreach ($variableReads as [$read, $channel]) {
                $this->taint->addNode($channel);
                $this->taint->addPath($variable, $read, 'arg');
                $this->taint->addPath($channel, $read, 'arg');
            }
        }
    }

    public function taintSinks(string $templateName): void
    {
        $sink = self::getForTemplate($templateName);
        $this->taint->addNode($sink);
        foreach ($this->parentNodes as $source) {
            $this->taint->addPath($source, $sink, 'return');
        }
    }

    /**
     * The node of what the template outputs, which taints flow out of the template through.
     *
     * @psalm-pure
     */
    public static function getForTemplate(string $templateName): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch($templateName);
    }

    /**
     * The node of a variable of the context of the template, which taints flow into the template through.
     *
     * Each variable has its own node, rather than taking the key of its name of a node of the whole context: Psalm
     * follows a single flow of given taints through a node, so the flows of several keys would leave by one of them.
     *
     * @psalm-pure
     */
    public static function getForTemplateVariable(string $templateName, string $variableName): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#'.$variableName);
    }

    /**
     * The node of what a variable of the context of the template holds, for an integration that gives apart what the
     * variable gives when printed (see getForTemplateVariableString()): what the template reads its attributes from,
     * and what it reads of the variable everywhere but when printing it, as is or with `raw`. Taints given to
     * getForTemplateVariable() reach both.
     *
     * @psalm-pure
     */
    public static function getForTemplateVariableObject(string $templateName, string $variableName): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#'.$variableName.'#object');
    }

    /**
     * The node of what a variable of the context of the template gives when converted to a string, for an integration
     * that knows it (e.g. what the __toString of an object returns, escaping what the object holds): what printing the
     * variable, as is or with `raw`, outputs. The template also reads it, with what the variable holds (see
     * getForTemplateVariableObject()), where it reads the variable as a value: given to a filter, a function or a
     * comparison.
     *
     * @psalm-pure
     */
    public static function getForTemplateVariableString(string $templateName, string $variableName): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#'.$variableName.'#string');
    }

    /**
     * Gives the attributes of the objects of the variable $variableName of the template what Twig gives for them from
     * the objects of $type, the type of a value of the variable, and from the objects of its items (of an array or of
     * a traversable object), which a loop over it gives. Also the chains of attributes, `a.b`, which give what Twig
     * gives for `b` from the objects of the type `a` is declared with (see getObjectAttribute()). For an integration
     * giving a variable to a template: the template doesn't tell the classes of its variables.
     *
     * @psalm-api
     */
    public static function taintTemplateVariableAttributes(Codebase $codebase, string $templateName, string $variableName, Union $type): void
    {
        if (null !== $codebase->taint_flow_graph) {
            TemplateEvaluator::evaluate($codebase, $codebase->taint_flow_graph, TemplateFileAnalyzer::getEnvironment($codebase), $templateName, [$variableName => $type]);
        }
    }

    /**
     * Gives the attributes of the objects of the variables the template reads what Twig gives for them from the values
     * of $context, the type of the context it is rendered with (see taintTemplateVariableAttributes()): a variable whose
     * key the analysis can't tell can be any of the values it can't tell the keys of.
     */
    public static function taintTemplateContextAttributes(Codebase $codebase, string $templateName, Union $context): void
    {
        if (null === $codebase->taint_flow_graph) {
            return;
        }

        foreach (ObjectAttributes::getAtomics($codebase, $context) as $atomic) {
            [$keyed, $others] = match (true) {
                $atomic instanceof TKeyedArray => [$atomic->properties, $atomic->fallback_params[1] ?? null],
                $atomic instanceof TArray || $atomic instanceof TIterable => [[], $atomic->type_params[1]],
                $atomic instanceof TClassStringMap => [[], $atomic->value_param],
                ObjectAttributes::mayBeObject($atomic) => [[], Type::getMixed()],
                default => [[], null],
            };
            TemplateEvaluator::evaluate($codebase, $codebase->taint_flow_graph, TemplateFileAnalyzer::getEnvironment($codebase), $templateName, $keyed, $others);
        }
    }

    /**
     * The node of a context the template is rendered with whose keys the analysis can't tell (Twig's `_context`),
     * whose key of the name of each variable of the template is that variable.
     *
     * @psalm-pure
     */
    public static function getForTemplateContext(string $templateName): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#_context');
    }

    /**
     * The node of the contexts the templates including the template give it (see includeTemplate()), which the PHP
     * callables needing the context are given, whatever variables it reads.
     *
     * @psalm-pure
     */
    private static function getForTemplateIncludedContext(string $templateName): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(strtolower($templateName).'#_context#included');
    }

    /**
     * The node of the variable $variableName of the context of the template: every read of it goes through the node
     * of the first one, $expression.
     */
    private function getContextVariable(string $variableName, Node $expression): DataFlowNode
    {
        return $this->unassignedVariables[$variableName] ??= $this->getNode($expression, $variableName, 'read');
    }

    /**
     * The node labelled $label of $twigNode, for what $kind tells apart. Twig only gives the line of a node, so the
     * nodes of a line with the same label are told apart by a number.
     */
    private function getNode(Node $twigNode, string $label, string $kind = ''): DataFlowNode
    {
        $key = spl_object_id($twigNode).' '.$kind.' '.$label;
        if (isset($this->nodes[$key])) {
            return $this->nodes[$key];
        }

        $line = $twigNode->getTemplateLine();
        $count = $this->labelCounts[$line.' '.$label] = ($this->labelCounts[$line.' '.$label] ?? 0) + 1;

        $node = DataFlowNode::getForAssignment(1 === $count ? $label : $label.'#'.$count, $this->getLineLocation($line));
        $this->taint->addNode($node);

        return $this->nodes[$key] = $node;
    }

    /**
     * @psalm-capabilities read-props|write-this-props|write-refs
     */
    /**
     * The location the call of $expression is specialized to (see getCallSpecialization()). A Twig node only knows
     * its line, so each call of a line starts at an offset of its own in it: the calls of a line don't share their
     * specialized nodes.
     */
    private function getCallLocation(Node $expression): CodeLocation
    {
        $line = $expression->getTemplateLine();
        if (null === $this->callOffsets) {
            /** @var \WeakMap<Node, int> $callOffsets */
            $callOffsets = new \WeakMap();
            $this->callOffsets = $callOffsets;
        }
        if (!isset($this->callOffsets[$expression])) {
            $this->callOffsets[$expression] = $this->callsOnLine[$line] = ($this->callsOnLine[$line] ?? -1) + 1;
        }

        $location = $this->getLineLocation($line);
        $start = min($location->raw_file_start + $this->callOffsets[$expression], max($location->raw_file_start, $location->raw_file_end - 1));

        return new CodeLocation\Raw($this->sourceContext->getCode(), $this->sourceContext->getPath(), $this->sourceContext->getName(), $start, $location->raw_file_end);
    }

    private function getLineLocation(int $line): CodeLocation
    {
        $code = $this->sourceContext->getCode();
        if (null === $this->lineOffsets) {
            $this->lineOffsets = [0];
            $offset = 0;
            while (false !== $offset = strpos($code, "\n", $offset)) {
                $this->lineOffsets[] = ++$offset;
            }
        }

        $start = $this->lineOffsets[$line - 1] ?? 0;
        $end = isset($this->lineOffsets[$line]) ? $this->lineOffsets[$line] - 1 : \strlen($code);

        return new CodeLocation\Raw($code, $this->sourceContext->getPath(), $this->sourceContext->getName(), $start, $end);
    }

    /**
     * See ObjectAttributes::addAttributeProvider().
     *
     * @param class-string<AttributeProviderInterface> $provider
     *
     * @psalm-api
     */
    public static function addAttributeProvider(string $provider): void
    {
        ObjectAttributes::addAttributeProvider($provider);
    }
}
