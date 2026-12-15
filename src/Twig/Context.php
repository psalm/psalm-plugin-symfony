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
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\Analyzer\FileAnalyzer;
use Psalm\Internal\Analyzer\FunctionLikeAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\Call\FunctionCallReturnTypeFetcher;
use Psalm\Internal\Analyzer\StatementsAnalyzer;
use Psalm\Internal\Codebase\InternalCallMapHandler;
use Psalm\Internal\Codebase\ReceiverPropertyTaints;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\Codebase\TaintStore;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Internal\MethodIdentifier;
use Psalm\Internal\Provider\ClassLikeStorageProvider;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\Internal\Type\TemplateInferredTypeReplacer;
use Psalm\Internal\Type\TemplateResult;
use Psalm\Internal\Type\TypeExpander;
use Psalm\Internal\Type\TypeVariableTracker;
use Psalm\Plugin\EventHandler\Event\AddRemoveTaintsEvent;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Storage\FunctionLikeStorage;
use Psalm\Storage\MethodStorage;
use Psalm\Storage\PropertyStorage;
use Psalm\Type;
use Psalm\Type\Atomic\Scalar;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TClassStringMap;
use Psalm\Type\Atomic\TClosedResource;
use Psalm\Type\Atomic\TConditional;
use Psalm\Type\Atomic\TGenericObject;
use Psalm\Type\Atomic\TIterable;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNever;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TResource;
use Psalm\Type\Atomic\TTemplateParam;
use Psalm\Type\Atomic\TVoid;
use Psalm\Type\TaintKind;
use Psalm\Type\Union;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\CoreExtension;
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
use Twig\Node\Expression\VariadicExpression;
use Twig\Node\ForNode;
use Twig\Node\ImportNode;
use Twig\Node\IncludeNode;
use Twig\Node\MacroNode;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Node\Nodes;
use Twig\Node\PrintNode;
use Twig\Node\SetNode;
use Twig\Source;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;
use Twig\Util\CallableArgumentsExtractor;

/**
 * @psalm-type IncludedVariables = array{
 *     keyed: array<string, list<DataFlowNode>>,
 *     unkeyed: list<DataFlowNode>,
 *     whole: list<DataFlowNode>,
 *     objects: array<string, list<string>>,
 *     printed: array<string, list<DataFlowNode>>,
 * } the variables an include gives: the values of the keys of `with` by name, those of its keys the analysis can't
 *   tell, and the arrays it can't tell the keys of; and by name the bases of the attributes of the objects of the
 *   values of the keys of `with` (see getObjectsAttributeBases()), and what printing those set to a variable gives
 *   (see taintPrintedVariable()), whose keyed values are then what the variable holds
 */
final class Context
{
    /** The prefix of the templates Psalm names the parameters a conditional type names by (see FunctionLikeDocblockScanner) */
    private const PARAMETER_TEMPLATE_PREFIX = 'TGeneratedFromParam';

    /** The prefix Twig gives the names it reserves (Twig\Node\Expression\TempNameExpression::RESERVED_NAME_PREFIX) */
    private const RESERVED_NAME_PREFIX = "\u{035C}";
    /** the most methods, a method and its overrides, a method call or an attribute of an object is linked to (see getMethodCallTaintDestination() and getMethodReturns()) */
    private const MAX_CALLED_METHODS = 8;

    /** the most attributes of a chain, `variable.a.b.c`, whose objects the analysis resolves (see getAttributePath()), also through the variables set to a chain or looping over one (see getTemplateReads()) */
    private const MAX_ATTRIBUTE_DEPTH = 3;

    /** the attribute of a chain whose name is only known when rendering: any public property or method (see getAttributePath()) */
    private const ANY_ATTRIBUTE = '*';

    /** what the nodes of the attributes of the objects whose class the analysis can't tell start with (see getAnyObjectAttribute()) */
    private const ANY_OBJECT = '*';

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

    /** @var array<string, list<string>> the attributes of the objects a variable set by the template can have (see getAttributeBases()) */
    private $localAttributes = [];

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

    /** @var list<array<string, array{non-empty-list<DataFlowNode>|null, list<string>, non-empty-list<DataFlowNode>|null}>> the values, the attributes of their objects and what printing them gives, the targets of the loops the analysis is in had before them */
    private $loopTargets = [];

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

    /** @var array<string, string> the templates whose macros the template imports, by the variable it imports them as (see getMacroImports()) */
    private $macroImports = [];

    /** @var array<string, true> the nodes, by id, of what calls of macros give: markup, which autoescaping outputs as is */
    private $markups = [];

    /**
     * The variables, the attributes of their objects, what printing them gives, the output, the conditional depth and
     * the loop targets of the template, while in a macro.
     *
     * @var array{array<string, non-empty-list<DataFlowNode>>, array<string, list<string>>, array<string, non-empty-list<DataFlowNode>>, array<DataFlowNode>, int, list<array<string, array{non-empty-list<DataFlowNode>|null, list<string>, non-empty-list<DataFlowNode>|null}>>}|null
     */
    private $templateScope;

    /** @var array<string, array{variables: list<string>, attributes: list<non-empty-list<string>>}> template name => the variables it reads from its context, and the chains of attributes it reads (see getTemplateReads()) */
    private static $templateReads = [];

    /** @var array<string, array<string, MacroNode>> template name => its macros, by name (see getTemplateReads()) */
    private static $templateMacros = [];

    /** @var array<string, DataFlowNode|null> class and attribute => what Twig gives for the attribute of an object of the class (see getObjectAttribute()) */
    private static $objectAttributes = [];

    /** @var array<string, list<Union>> type and attribute => the types of what Twig gives for the attribute of an object of the type (see getAttributeTypes()) */
    private static array $attributeTypes = [];

    /** @var array<lowercase-string, list<ClassLikeStorage>>|null class or interface => the classes extending or implementing it */
    private static $descendants;

    /** @var array<lowercase-string, non-empty-list<array{string, MethodStorage, string}>>|null method name => the methods of that name of every class, with their method id and class */
    private static $methodsByName;

    /** @var array<string, non-empty-list<DataFlowNode>> class and method => what a call of the method on an object of the class returns (see getMethodReturns()) */
    private static array $methodReturns = [];

    /** @var array<class-string<AttributeProviderInterface>, true> the providers of what Twig reads through code the analysis can't follow (see addAttributeProvider()) */
    private static array $attributeProviders = [];

    /** @var array<string, DataFlowNode> attribute => what Twig gives for it from an object of any class (see getAnyObjectAttribute()) */
    private static array $anyObjectAttributes = [];

    /** @var array<string, list<string>>|null property name => the classes whose objects have a public or a magic property of that name (see getPropertyClasses()) */
    private static ?array $propertyClasses = null;

    /** @var list<array{ClassLikeStorage, lowercase-string, MethodStorage}>|null the magic methods giving something by their annotations (see getMagicReaders()) */
    private static ?array $magicReaders = null;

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

        // a macro only sees its arguments and the globals of Twig, which the analysis doesn't know the values of
        return null === $this->templateScope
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

        // a macro doesn't see the variables of the template (see getObjectVariable())
        return null === $this->templateScope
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
     * The nodes of what the chain of attributes $path (see getAttributePath()) gives from the properties and the
     * methods of the objects $variable holds: those of the classes of the values the variable is given, and of the
     * objects their attributes give (see taintTemplateVariableAttributes()).
     *
     * @param non-empty-list<string> $path
     *
     * @return list<DataFlowNode>
     */
    public function getObjectAttributeSources(NameExpression $variable, array $path): array
    {
        $nodes = [];
        foreach ($this->getAttributeBases((string) $variable->getAttribute('name')) as $base) {
            $nodes[] = $node = self::getAttributeNode($base, implode('.', $path));
            $this->taint->addNode($node);
        }

        return $nodes;
    }

    /**
     * The variable whose objects $expression, `variable.a.b(...)`, reads a chain of attributes of, and that chain:
     * `a`, then `b()` of what `a` gives (`()` for a method call). An attribute whose name is only known when rendering,
     * `attribute(variable, name)`, is `*`: any of them (see getObjectAttribute()). A key read like `variable['a']`,
     * which of the objects only an ArrayAccess has, is `a{}`. The characters of a name that have a meaning in a chain
     * are escaped (see parseAttribute()). Null for an attribute of something else than a variable, or for a chain of more
     * than MAX_ATTRIBUTE_DEPTH attributes.
     *
     * @return array{NameExpression, non-empty-list<string>}|null
     */
    public static function getAttributePath(GetAttrExpression $expression): ?array
    {
        $path = [];
        $node = $expression;
        do {
            $attribute = $node->getNode('attribute');
            // from the last attribute to the first
            $name = $attribute instanceof ConstantExpression ? self::escapeAttributeName((string) $attribute->getAttribute('value')) : self::ANY_ATTRIBUTE;
            $path[] = $name.match ($node->getAttribute('type')) {
                'method' => '()',
                'array' => '{}',
                default => '',
            };
            $node = $node->getNode('node');
        } while ($node instanceof GetAttrExpression);

        $path = array_reverse($path);

        return \count($path) <= self::MAX_ATTRIBUTE_DEPTH && $node instanceof NameExpression && !$node instanceof AssignNameExpression
            ? [$node, $path]
            : null;
    }

    /**
     * The name of an attribute in a chain (see getAttributePath()), where `\`, `.`, `#`, `*` and brackets have a meaning.
     *
     * @psalm-pure
     */
    private static function escapeAttributeName(string $name): string
    {
        return addcslashes($name, '\\.#*()[]{}');
    }

    /**
     * The name of the attribute $attribute of a chain (see getAttributePath()), null if it is only known when rendering,
     * and whether it is a method call, `name()`, or a key read, `name{}`.
     *
     * @return array{string|null, bool, bool}
     *
     * @psalm-pure
     */
    private static function parseAttribute(string $attribute): array
    {
        $isMethodCall = str_ends_with($attribute, '()');
        $isKey = str_ends_with($attribute, '{}');
        $name = $isMethodCall || $isKey ? substr($attribute, 0, -2) : $attribute;

        return [self::ANY_ATTRIBUTE === $name ? null : stripcslashes($name), $isMethodCall, $isKey];
    }

    /**
     * Gives the name of the last attribute of the chain $path of $variable, only known when rendering, the taints of
     * $sources: the magic methods Twig may call for it take it (see taintAttributeName()).
     *
     * @param non-empty-list<string> $path
     * @param list<DataFlowNode>     $sources
     */
    public function addAttributeNameSources(NameExpression $variable, array $path, array $sources): void
    {
        foreach ([] === $sources ? [] : $this->getAttributeBases((string) $variable->getAttribute('name')) as $base) {
            $node = self::getAttributeNameNode($base, implode('.', $path));
            $this->taint->addNode($node);
            foreach ($sources as $source) {
                $this->taint->addPath($source, $node, 'arg');
            }
        }
    }

    /**
     * The bases (see getAttributeBase()) of the attributes of the objects the variable $variableName can hold: its own
     * as a variable of the context of the template, or those of the variable or of the chain of attributes of a
     * variable it is set to, or of the items of the one it loops over (see taintAssignmentFromSources()).
     *
     * @return list<string>
     *
     * @psalm-capabilities read-props
     */
    private function getAttributeBases(string $variableName): array
    {
        if (isset($this->localVariables[$variableName])) {
            return $this->localAttributes[$variableName] ?? [];
        }

        // a macro doesn't see the variables of the template
        return null === $this->templateScope ? [self::getAttributeBase($this->sourceContext->getName(), $variableName)] : [];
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
                    $specialization = self::getCallSpecialization($codebase, $this->taint, $storage, $this->getCallLocation($expression));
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
    public function callArrowArguments(array $arguments, \Closure $getSources, array $receiver = [], ?Node $receiverExpression = null): array
    {
        $arrows = array_values(array_filter($arguments, static fn (Node $argument): bool => $argument instanceof ArrowFunctionExpression));
        if ([] === $arrows) {
            return [$getSources, []];
        }

        $sources = [];
        $given = array_map(static fn (DataFlowNode $source): array => [$source, 'arg'], $receiver);
        $bases = null === $receiverExpression ? [] : [...$this->getObjectsAttributeBases($receiverExpression), ...$this->getObjectsAttributeBases($receiverExpression, true)];
        foreach ($arguments as $argument) {
            if (!$argument instanceof ArrowFunctionExpression) {
                $sources[spl_object_id($argument)] = $argumentSources = $getSources($argument);
                foreach ($argumentSources as $source) {
                    $given[] = [$source, 'arg'];
                }
                $bases = [...$bases, ...$this->getObjectsAttributeBases($argument), ...$this->getObjectsAttributeBases($argument, true)];
            }
        }

        $results = [];
        foreach ($arrows as $arrow) {
            $parameters = array_fill(0, \count($arrow->getNode('names')), $given);
            $results[] = $result = $this->callArrow($arrow, $parameters, array_values(array_unique($bases)), $getSources)[0];
            $sources[spl_object_id($arrow)] = [$result];
        }

        return [
            static fn (Node $node): array => $sources[spl_object_id($node)] ?? $getSources($node),
            $results,
        ];
    }

    /**
     * Calls the arrow function $arrow, a template expression Twig compiles to a closure: its parameters take the nodes
     * $parameters gives each of them by position, through their paths, and hold the objects of $bases (see
     * getAttributeBases()), in its body only, which sees the variables of the template too. Its body is analyzed as an
     * expression of the template: the calls it makes go through their PHP callables, and their sinks are reached.
     *
     * @param list<list<array{DataFlowNode, string}>> $parameters
     * @param list<string>                            $bases
     * @param \Closure(Node): list<DataFlowNode>      $getSources
     *
     * @return array{DataFlowNode, list<DataFlowNode>} the node of what it returns, and those of its parameters
     */
    public function callArrow(ArrowFunctionExpression $arrow, array $parameters, array $bases, \Closure $getSources): array
    {
        $scope = [$this->localVariables, $this->localAttributes, $this->localStrings];
        $parameterNodes = [];
        foreach (iterator_to_array($arrow->getNode('names'), false) as $position => $name) {
            $parameterName = (string) $name->getAttribute('name');
            $parameterNodes[] = $parameterNode = $this->getNode($name, $parameterName, 'arrow parameter');
            foreach ($parameters[$position] ?? [] as [$source, $pathType]) {
                $this->taint->addPath($source, $parameterNode, $pathType);
            }

            $this->localVariables[$parameterName] = [$parameterNode];
            $this->localAttributes[$parameterName] = $bases;
            unset($this->localStrings[$parameterName]);
        }

        $result = $this->getNode($arrow, 'arrow');
        foreach ($getSources($arrow->getNode('expr')) as $source) {
            $this->taint->addPath($source, $result, 'arg');
        }

        // the closure is given a copy of the context: what it sets doesn't outlive it
        [$this->localVariables, $this->localAttributes, $this->localStrings] = $scope;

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
        $arrow = self::getArgument($expression, 0, 'arrow');
        if (!$expression instanceof FilterExpression || !\in_array($filter, ['map', 'filter', 'find', 'sort', 'reduce'], true) || !$arrow instanceof ArrowFunctionExpression) {
            return null;
        }

        $taintDestination = $this->getNode($expression, 'filter_'.self::getFilterName($expression));
        $array = $expression->getNode('node');
        $arraySources = $getSources($array);
        $items = array_map(static fn (DataFlowNode $source): array => [$source, 'arrayvalue-fetch'], $arraySources);
        $keys = array_map(static fn (DataFlowNode $source): array => [$source, 'arraykey-fetch'], $arraySources);
        $bases = [...$this->getObjectsAttributeBases($array, true), ...$this->getObjectsAttributeBases($array)];

        $initial = 'reduce' === $filter ? self::getArgument($expression, 1, 'initial') : null;
        $initialSources = null === $initial ? [] : $getSources($initial);
        $parameters = match ($filter) {
            'sort' => [$items, $items],
            'reduce' => [array_map(static fn (DataFlowNode $source): array => [$source, 'arg'], $initialSources), $items, $keys],
            default => [$items, $keys],
        };

        [$result, $parameterNodes] = $this->callArrow($arrow, $parameters, $bases, $getSources);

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
        $strategy = self::getArgument($expression, 0, 'strategy');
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
                    $specialization = self::getCallSpecialization($codebase, $this->taint, $storage, $location);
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

            foreach (self::getTemplateReads($this->twig, $templateName)['variables'] as $variableName) {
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
        if ([] === $methods || self::MAX_CALLED_METHODS < \count($methods) || !self::isOneHierarchy($codebase, $methods)) {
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
            $specialization = self::getCallSpecialization($codebase, $this->taint, $storage, $location);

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
     * $location, that of a call of $method, if Psalm specializes the calls of $method to their locations, as it does
     * its PHP calls (see TaintFlowGraph::isCallSpecialized()): those of a method annotated with
     * `@psalm-taint-specialize` or pure, and those of a method of the project that can't be overridden, as long as
     * it turns out to be pure. Else null. A method whose calls are specialized returns to each call only what that
     * call gives it, and what it returns of its own: its unspecialized return node must have no edge, which would
     * take what every call gives it, and stop it from returning to the calls.
     */
    private static function getCallSpecialization(Codebase $codebase, TaintFlowGraph $graph, FunctionLikeStorage $method, ?CodeLocation $location): ?CodeLocation
    {
        return null !== $location && TaintFlowGraph::isCallSpecialized($graph, $codebase, $method, $location) ? $location : null;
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
     * template give (see getObjectAttributeSources()).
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
            || (!$class->final && [] !== self::getDescendants($className))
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
        foreach ([$storage, ...self::getDescendants($className)] as $class) {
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
        $methodsByName = self::getMethodsByName($codebase);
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
     * The methods of every class, by lowercase name, with the method id their body uses.
     *
     * @return array<lowercase-string, non-empty-list<array{string, MethodStorage, string}>>
     */
    private static function getMethodsByName(Codebase $codebase): array
    {
        if (null !== self::$methodsByName) {
            return self::$methodsByName;
        }

        $methodsByName = [];
        foreach ($codebase->classlike_storage_provider::getAll() as $classStorage) {
            if ($classStorage->is_trait) {
                // Psalm analyzes the body of a method of a trait as one of each class using it
                continue;
            }

            foreach ($classStorage->methods as $methodName => $methodStorage) {
                // the implementations of an abstract method are methods of other classes, and a template calls none
                // but the public ones
                if ($methodStorage->abstract || ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $methodStorage->visibility) {
                    continue;
                }

                $methodsByName[$methodName][] = [$classStorage->name.'::'.($methodStorage->cased_name ?? $methodName), $methodStorage, $classStorage->name];
            }

            // the methods of the traits it uses, whose bodies it analyzes, keyed by the class (see
            // FunctionLikeAnalyzer::getBodyMethodId()), and not those of the traits its parents use
            foreach ($classStorage->declaring_method_ids as $methodName => $declaringMethodId) {
                if (isset($classStorage->methods[$methodName])
                    || !$codebase->classlike_storage_provider->get($declaringMethodId->fq_class_name)->is_trait
                ) {
                    continue;
                }

                $methodStorage = $codebase->methods->getStorage($declaringMethodId);
                $methodId = new MethodIdentifier($classStorage->name, $methodName);
                if ($methodStorage->abstract || ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $methodStorage->visibility || FunctionLikeAnalyzer::getBodyMethodId($codebase, $methodId)->fq_class_name !== $classStorage->name) {
                    continue;
                }

                $methodsByName[$methodName][] = [FunctionLikeAnalyzer::getCasedBodyMethodId($codebase, $methodId), $methodStorage, $classStorage->name];
            }
        }

        return self::$methodsByName = $methodsByName;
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
    private static function getCallableTargets(Codebase $codebase, $callable, ?string $scannedFile = null): array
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
     * The objects of the value are those $objectsOf, the value it is set to or loops over, holds, or its items if
     * $isItem (see getObjectsAttributeBases()). A variable set to a variable takes apart what that one holds and what
     * it prints (see taintObjectVariable() and taintPrintedVariable()), rather than $sources; one looping over a
     * variable takes the items of what that one holds.
     *
     * The markup the value gives, $markupSources (see isMarkup()), also flows into a node of its own, which holds
     * markup: autoescaping outputs it as is, and escapes the rest of the value.
     *
     * @param list<DataFlowNode> $sources
     * @param list<DataFlowNode> $markupSources
     */
    public function taintAssignmentFromSources(NameExpression $destinationVariable, array $sources, string $pathType = 'arg', bool $always = false, ?Node $objectsOf = null, bool $isItem = false, array $markupSources = []): void
    {
        /** @var string $destinationName */
        $destinationName = $destinationVariable->getAttribute('name');
        $taintDestination = $this->getNode($destinationVariable, $destinationName);

        $printed = null;
        $value = null === $objectsOf ? null : self::getObjectsPath($objectsOf);
        if (null !== $value && [] === $value[1]) {
            $sources = $this->taintObjectVariable($value[0]);
            // the items of a variable are those of what it holds, which they print
            if (!$isItem) {
                $printed = $this->getNode($destinationVariable, '(string) '.$destinationName);
                foreach ($this->taintPrintedVariable($value[0]) as $source) {
                    $this->taint->addPath($source, $printed, $pathType);
                }
            }
        }

        foreach ($sources as $source) {
            $this->taint->addPath($source, $taintDestination, $pathType);
        }

        $attributes = null === $objectsOf ? [] : $this->getObjectsAttributeBases($objectsOf, $isItem);

        $isConditional = 0 < $this->conditionalDepth && !$always;
        if ($isConditional) {
            $attributes = array_values(array_unique([...$this->getAttributeBases($destinationName), ...$attributes]));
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
        $this->localAttributes[$destinationName] = $attributes;
    }

    /**
     * The bases of the attributes of the objects $value holds, or of its items if $isItem: if it is a variable or a
     * chain of attributes of one (see getObjectsPath()), those of the chain from the bases of the variable,
     * `tpl#variable.a`, or `tpl#variable.a[]` for its items. Those of a chain longer than MAX_ATTRIBUTE_DEPTH have no
     * sources (see getTemplateReads()).
     *
     * @return list<string>
     */
    public function getObjectsAttributeBases(Node $value, bool $isItem = false): array
    {
        $objects = self::getObjectsPath($value);

        return null === $objects ? [] : array_map(
            static fn (string $base): string => implode('.', [$base, ...$objects[1]]).($isItem ? '[]' : ''),
            $this->getAttributeBases((string) $objects[0]->getAttribute('name')),
        );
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
                $this->localAttributes[$targetName] ?? [],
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

        foreach (array_pop($this->loopTargets) ?? [] as $targetName => [$value, $attributes, $strings]) {
            unset($this->localVariables[$targetName], $this->localAttributes[$targetName], $this->localStrings[$targetName]);
            if (null !== $value) {
                $this->localVariables[$targetName] = $value;
                $this->localAttributes[$targetName] = $attributes;
            }

            if (null !== $strings) {
                $this->localStrings[$targetName] = $strings;
            }
        }
    }

    /**
     * Reads the templates whose macros the template, $module, imports (see getMacroImports()).
     */
    public function setMacroImports(ModuleNode $module): void
    {
        $this->macroImports = self::getMacroImports($module, $this->sourceContext->getName());
    }

    /**
     * Enters the body of $macro, which only sees the arguments its calls give it (see callMacro()), and the objects
     * they hold. What it prints is what calling it outputs, rather than what the template outputs.
     */
    public function enterMacro(MacroNode $macro): void
    {
        $this->templateScope = [$this->localVariables, $this->localAttributes, $this->localStrings, $this->parentNodes, $this->conditionalDepth, $this->loopTargets];

        $templateName = $this->sourceContext->getName();
        [$parameters, $varargs] = $this->getMacroParameters($templateName, $macro);
        $this->localVariables = array_map(static fn (DataFlowNode $parameter): array => [$parameter], $parameters);
        $this->localAttributes = [];
        $this->localStrings = [];
        foreach ($parameters as $name => $_) {
            $this->localAttributes[$name] = [self::getMacroParameterBase($templateName, $macro, $name)];
            $this->localStrings[$name] = [$this->getMacroParameterString($templateName, $macro, $name)];
        }
        // the arguments the macro has no parameter for are in `varargs`, or in the variable it declares for them
        $variadicName = $macro->hasAttribute('variadic_name') ? $macro->getAttribute('variadic_name') : null;
        foreach (['varargs', ...(\is_string($variadicName) ? [$variadicName] : [])] as $name) {
            $this->localVariables[$name] = [$varargs];
            $this->localAttributes[$name] = [self::getMacroParameterBase($templateName, $macro, 'varargs')];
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
            [$this->localVariables, $this->localAttributes, $this->localStrings, $this->parentNodes, $this->conditionalDepth, $this->loopTargets] = $this->templateScope;
            $this->templateScope = null;
        }
    }

    /**
     * Calls the macro $call calls, giving its parameters the taints of $arguments, the sources of each argument by
     * position or name (null for arguments unpacked into all of them), and the bases of the attributes of the objects
     * the argument holds (see getObjectsAttributeBases()): the parameter holds them, and `varargs` holds those of the
     * arguments the macro has no parameter for as its items. The parameter prints what the argument prints (see
     * taintPrintedVariable()), the nodes of the last element of the argument.
     *
     * @param list<array{int|string|null, list<DataFlowNode>, list<string>, list<DataFlowNode>}> $arguments
     *
     * @return DataFlowNode|null the node of what the macro outputs, null if the analysis can't tell which macro it is
     */
    public function callMacro(MacroReferenceExpression $call, array $arguments): ?DataFlowNode
    {
        $called = self::getCalledMacro($this->twig, $call, $this->macroImports, $this->sourceContext->getName());
        if (null === $called) {
            return null;
        }

        [$templateName, $macro] = $called;
        [$parameters, $varargs] = $this->getMacroParameters($templateName, $macro);
        $names = array_keys($parameters);
        $varargsBase = self::getMacroParameterBase($templateName, $macro, 'varargs');

        $paths = self::getTemplateReads($this->twig, $templateName)['attributes'];
        foreach ($arguments as [$key, $sources, $bases, $printed]) {
            // the parameters the argument gives, which hold its objects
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
                $this->linkAttributes($bases, $varargsBase, $paths, true);
                // and as the values of its keys: those of the positions after the parameters, or the names
                $varargsKey = \is_int($key) ? (string) ($key - \count($names)) : $key;
                foreach ($paths as $path) {
                    $isItem = str_ends_with($path[0], '[]');
                    [$name, $isMethodCall] = self::parseAttribute($isItem ? substr($path[0], 0, -2) : $path[0]);
                    $argumentPath = \array_slice($path, 1);
                    if ([] !== $argumentPath && !$isMethodCall && (null === $name || null === $varargsKey || $name === $varargsKey)) {
                        foreach ($bases as $base) {
                            $this->linkAttribute($base.($isItem ? '[]' : ''), $argumentPath, $varargsBase, $path);
                        }
                    }
                }
            }

            foreach ($sources as $source) {
                foreach ($destinations as $destination) {
                    $this->taint->addPath($source, $destination, 'arg');
                }
            }

            foreach ($given as $name) {
                $this->linkAttributes($bases, self::getMacroParameterBase($templateName, $macro, $name), $paths);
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
     * The templates whose macros the template $tree, $templateName, imports, by the variable it imports them as:
     * `m` for `{% import 'macros.html.twig' as m %}`, and for `{% from ... import show %}` the variable Twig gives
     * the calls of `show` (see getMacroImportKey()). `_self` is the template itself.
     *
     * @return array<string, string>
     */
    private static function getMacroImports(Node $tree, string $templateName): array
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
     * The template, and the macro of it, $call, made in the template $templateName importing $imports (see
     * getMacroImports()), calls by its name: one of the template itself (`_self`), or of a template it imports. Null
     * if the analysis can't tell which.
     *
     * @param array<string, string> $imports
     *
     * @return array{string, MacroNode}|null
     */
    private static function getCalledMacro(Environment $twig, MacroReferenceExpression $call, array $imports, string $templateName): ?array
    {
        $name = $call->getAttribute('name');
        $template = $call->getNode('template');
        $template = $template->hasAttribute('name') && '_self' === $template->getAttribute('name')
            ? $templateName
            : $imports[self::getMacroImportKey($template)] ?? null;
        if (null === $template || !\is_string($name)) {
            return null;
        }

        self::getTemplateReads($twig, $template);
        $macros = self::$templateMacros[$template] ?? [];
        // older Twig versions name the macro called after the method it compiles to (`macro_name`)
        if (!isset($macros[$name]) && str_starts_with($name, 'macro_')) {
            $name = substr($name, \strlen('macro_'));
        }

        return isset($macros[$name]) ? [$template, $macros[$name]] : null;
    }

    /**
     * Where the attributes of the objects of the parameter $name of $macro, of the template $templateName, come from
     * (see getAttributeBase()): the objects of the arguments its calls give it (see callMacro()).
     */
    private static function getMacroParameterBase(string $templateName, MacroNode $macro, string $name): string
    {
        return self::getAttributeBase($templateName, '_self.'.(string) $macro->getAttribute('name').'('.$name.')');
    }

    /**
     * The node of what $macro, of the template $templateName, outputs: what its calls, in any template, give.
     */
    private static function getMacroOutput(TaintFlowGraph $graph, string $templateName, MacroNode $macro): DataFlowNode
    {
        $output = DataFlowNode::getForPropertyFetch(self::getAttributeBase($templateName, '_self.'.(string) $macro->getAttribute('name').'()'));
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
        $arguments = $macro->getNode('arguments');
        if ($arguments instanceof ArrayExpression) {
            $names = array_map(
                static function (array $pair): string {
                    $name = (string) $pair['key']->getAttribute('name');

                    // Twig prefixes the names it reserves, such as `context`
                    return str_starts_with($name, self::RESERVED_NAME_PREFIX) ? substr($name, \strlen(self::RESERVED_NAME_PREFIX)) : $name;
                },
                $arguments->getKeyValuePairs(),
            );
        } else {
            // Twig < 3.15 gives the default values by name
            $names = array_map('strval', array_keys(iterator_to_array($arguments)));
        }

        $parameters = [];
        foreach ([...$names, 'varargs'] as $name) {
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
     * getTemplateReads()) what $variables gives it, and if $withContext the variable of its name of this template. The
     * objects of the variable have the attributes the included template reads: those of the objects of the value of
     * the key of `with` it is given, or of the variable of this template, whose chains getTemplateReads() reads.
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
        $includedReads = self::getTemplateReads($this->twig, $includedTemplateName);
        foreach ($includedReads['variables'] as $variableName) {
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

            $bases = $variables['objects'][$variableName] ?? [];
            if ($withContext && !isset($variables['keyed'][$variableName])) {
                $channels = [$this->getObjectVariable($variableName, $includeNode), $this->getPrintedVariable($variableName, $includeNode)];
                $bases = $this->getAttributeBases($variableName);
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

            $this->linkAttributes($bases, self::getAttributeBase($includedTemplateName, $variableName), $includedReads['attributes']);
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
     * Gives the chains of attributes $paths of the objects of $destinationBase, and of its items, those of the objects
     * of each of $bases, and of their items. If $asItems, the objects of $bases are rather the items of
     * $destinationBase.
     *
     * @param list<string>                 $bases
     * @param list<non-empty-list<string>> $paths
     */
    private function linkAttributes(array $bases, string $destinationBase, array $paths, bool $asItems = false): void
    {
        foreach ($bases as $base) {
            foreach ($asItems ? ['' => '[]'] : ['' => '', '[]' => '[]'] as $items => $destinationItems) {
                foreach ($paths as $path) {
                    $this->linkAttribute($base.$items, $path, $destinationBase.$destinationItems, $path);
                }
            }
        }
    }

    /**
     * Gives the chain of attributes $destinationPath of the objects of $destinationBase the chain $path of those of
     * $base. The name of the last attribute, if it is only known when rendering, goes the other way, to the objects.
     *
     * @param non-empty-list<string> $path
     * @param non-empty-list<string> $destinationPath
     */
    private function linkAttribute(string $base, array $path, string $destinationBase, array $destinationPath): void
    {
        $attribute = implode('.', $path);
        $destinationAttribute = implode('.', $destinationPath);
        $links = [[self::getAttributeNode($base, $attribute), self::getAttributeNode($destinationBase, $destinationAttribute)]];
        if (null === self::parseAttribute($path[\count($path) - 1])[0]) {
            $links[] = [self::getAttributeNameNode($destinationBase, $destinationAttribute), self::getAttributeNameNode($base, $attribute)];
        }

        foreach ($links as [$source, $destination]) {
            $this->taint->addNode($source);
            $this->taint->addNode($destination);
            $this->taint->addPath($source, $destination, 'arg');
        }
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
     */
    public static function taintTemplateVariableAttributes(Codebase $codebase, string $templateName, string $variableName, Union $type): void
    {
        $graph = $codebase->taint_flow_graph;
        $attributes = null === $graph ? [] : self::getTemplateReads(TemplateFileAnalyzer::getEnvironment($codebase), $templateName)['attributes'];
        if (null === $graph || [] === $attributes) {
            return;
        }

        $base = self::getAttributeBase($templateName, $variableName);
        $types = [
            $base => [$type],
            $base.'[]' => self::getItemTypes($codebase, $type),
        ];

        foreach ($types as $objectsBase => $baseTypes) {
            foreach ($attributes as $path) {
                $attribute = $path[\count($path) - 1];
                $objects = self::getChainObjects($codebase, $graph, $baseTypes, \array_slice($path, 0, -1));
                foreach ($objects as $object) {
                    $source = self::getObjectAttribute($codebase, $graph, $object, $attribute);
                    if (null !== $source) {
                        $destination = self::getAttributeNode($objectsBase, implode('.', $path));
                        $graph->addNode($destination);
                        $graph->addPath($source, $destination, 'arg');
                    }
                }
                self::taintAttributeName($codebase, $graph, $objects, $path, $objectsBase);
            }
        }
    }

    /**
     * The objects (see getObjects()) the chain of attributes $path (see getAttributePath()) gives from the values of
     * $types, the types of the attributes of $receiver if it is given: from an object, those its attribute is declared
     * to give (see getAttributeTypes()), as for a PHP fetch on what a property or a call gives, and from an array those
     * of the value of the key (see getKeyTypes()). In a chain, `name[]` stands for the items of what `name` gives, which
     * a loop over it gives (see getTemplateReads()).
     *
     * @param list<Union>  $types
     * @param list<string> $path
     *
     * @return list<TNamedObject|null>
     */
    private static function getChainObjects(Codebase $codebase, TaintFlowGraph $graph, array $types, array $path, ?TNamedObject $receiver = null): array
    {
        $objects = self::getObjects($codebase, $types, $receiver);
        $attribute = array_shift($path);
        if (null === $attribute) {
            return $objects;
        }

        $attributeObjects = [];
        foreach ($objects as $object) {
            $attributeObjects = [...$attributeObjects, ...null === $object ? [null] : self::getChainObjects($codebase, $graph, self::getAttributeTypes($codebase, $graph, $object, $attribute), $path, $object)];
        }

        $values = array_merge([], ...array_map(static fn (Union $type): array => self::getKeyTypes($codebase, $type, $attribute), $types));

        return self::uniqueObjects([...$attributeObjects, ...[] === $values ? [] : self::getChainObjects($codebase, $graph, $values, $path, $receiver)]);
    }

    /**
     * The types of the values the arrays of $type have for the attribute $attribute of a chain, `name` or `name{}` (see
     * getAttributePath()), or of their items for `name[]` and `name{}[]` (see getItemTypes()).
     *
     * @return list<Union>
     */
    private static function getKeyTypes(Codebase $codebase, Union $type, string $attribute): array
    {
        $isItem = str_ends_with($attribute, '[]');
        [$name, $isMethodCall] = self::parseAttribute($isItem ? substr($attribute, 0, -2) : $attribute);

        $values = [];
        foreach ($isMethodCall ? [] : self::getAtomics($codebase, $type) as $atomic) {
            $value = match (true) {
                $atomic instanceof TKeyedArray => null === $name
                    ? $atomic->getGenericValueType()
                    : $atomic->properties[$name] ?? $atomic->fallback_params[1] ?? null,
                $atomic instanceof TArray => $atomic->type_params[1],
                $atomic instanceof TClassStringMap => $atomic->value_param,
                default => null,
            };
            if (null !== $value) {
                $values = [...$values, ...$isItem ? self::getItemTypes($codebase, $value) : [$value]];
            }
        }

        return $values;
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

        $variables = self::getTemplateReads(TemplateFileAnalyzer::getEnvironment($codebase), $templateName)['variables'];
        foreach (self::getAtomics($codebase, $context) as $atomic) {
            $keyed = [];
            $others = null;
            if ($atomic instanceof TKeyedArray) {
                $keyed = $atomic->properties;
                $others = $atomic->fallback_params[1] ?? null;
            } elseif ($atomic instanceof TArray) {
                $others = $atomic->type_params[1];
            } elseif (self::mayBeObject($atomic)) {
                $others = Type::getMixed();
            }

            foreach ($keyed as $variableName => $type) {
                self::taintTemplateVariableAttributes($codebase, $templateName, (string) $variableName, $type);
            }

            if (null === $others || $others->isNever()) {
                continue;
            }

            foreach ($variables as $variableName) {
                if (!isset($keyed[$variableName])) {
                    self::taintTemplateVariableAttributes($codebase, $templateName, $variableName, $others);
                }
            }
        }
    }

    /**
     * Gives the magic methods Twig may call for the last attribute of the chain $path, if its name is only known when
     * rendering, of $objects, what the rest of the chain gives (see getChainObjects()) from what $base (see
     * getAttributeBase()) holds, that name, and gives the attribute what they return of it.
     *
     * @param list<TNamedObject|null> $objects
     * @param non-empty-list<string>  $path
     */
    private static function taintAttributeName(Codebase $codebase, TaintFlowGraph $graph, array $objects, array $path, string $base): void
    {
        $attribute = $path[\count($path) - 1];
        if ([] === $objects || null !== self::parseAttribute($attribute)[0]) {
            return;
        }

        $chain = implode('.', $path);
        $name = self::getAttributeNameNode($base, $chain);
        $graph->addNode($name);
        foreach ($objects as $object) {
            if (null === $object) {
                // the magic methods of any class, linked to a name of their own once
                self::getAnyObjectAttribute($codebase, $graph, $attribute);
                $graph->addPath($name, self::getAttributeNameNode(self::ANY_OBJECT, $attribute), 'arg');
                continue;
            }

            $storage = $codebase->classlike_storage_provider->get($object->value);
            $methods = [];
            foreach (self::getMagicMethods($codebase, $storage, $attribute) as [$methodName, , $method]) {
                $methods[FunctionLikeAnalyzer::getCasedBodyMethodId($codebase, new MethodIdentifier($storage->name, $methodName))] = $method;
                foreach (self::getOverrides($storage, $methodName) as $override => $overrideMethod) {
                    $methods[$override] = $overrideMethod;
                }
            }
            self::callWithAttributeName($codebase, $graph, $name, $methods, self::getAttributeNode($base, $chain));
        }
    }

    /**
     * Gives the magic methods $methods, by method id, the name of an attribute, $name, and $destination what they
     * return of it. A method whose calls Psalm specializes (see getCallSpecialization()) only returns it to
     * $destination.
     *
     * @param array<string, MethodStorage> $methods
     */
    private static function callWithAttributeName(Codebase $codebase, TaintFlowGraph $graph, DataFlowNode $name, array $methods, DataFlowNode $destination): void
    {
        $graph->addNode($destination);
        foreach ($methods as $methodId => $method) {
            // the call is in no file: its name only has to be its own
            $specialization = self::getCallSpecialization($codebase, $graph, $method, new CodeLocation\Raw('', '', $destination->id, 0, 0));
            $parameter = DataFlowNode::getForMethodArgument($methodId, 0, $method, $specialization);
            $graph->addNode($parameter);
            if (0 !== ($method->params[0]->sinks ?? 0)) {
                $graph->addSink($parameter);
            }
            $graph->addPath($name, $parameter, 'arg');

            $return = DataFlowNode::getForMethodReturn($methodId, $method, $specialization);
            $graph->addNode($return);
            $graph->addPath($return, $destination, 'arg');
            if (isset($method->return_source_params[0])) {
                $graph->addPath($name, $destination, $method->return_source_params[0], $method->added_taints, $method->removed_taints);
            }
        }
    }

    /**
     * Where the attributes of the objects of the variable $variableName of the context of the template come from: a
     * prefix of the nodes of its attributes (see getAttributeNode()), followed by `[]` for those of its items.
     *
     * @psalm-pure
     */
    private static function getAttributeBase(string $templateName, string $variableName): string
    {
        return strtolower($templateName).'#'.$variableName;
    }

    /**
     * The node of the attribute $attribute (`name`, or `name()` for a method call, or a chain of them like
     * `name().next`) of the objects of $base (see getAttributeBase()). Each attribute has its own node: Psalm follows
     * a single flow of given taints through a node, so the flows of several keys of a node of all of them would leave
     * by one of them.
     *
     * @psalm-pure
     */
    private static function getAttributeNode(string $base, string $attribute): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch($base.'.'.$attribute);
    }

    /**
     * The node of the name of the last attribute of the chain $attribute of the objects of $base (see
     * getAttributeNode()), if it is only known when rendering.
     *
     * @psalm-pure
     */
    private static function getAttributeNameNode(string $base, string $attribute): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch($base.'.'.$attribute.' name');
    }

    /**
     * The node of what Twig gives for the attribute $attribute of a chain (see getAttributePath()) of $object (see
     * getObjects()).
     *
     * For `name`, or `name()` for a method call, see Twig's CoreExtension::getAttribute(): a public
     * property `name`, or else what its public method `name`, or else `getName`, `isName` and `hasName`, return, as
     * for a PHP call (see getMethodReturns()), or else what its `__call` returns. A magic property may be missing, so
     * the methods are also called for it. But for a method call, also what its `offsetGet` returns, if it is an
     * ArrayAccess, and what its `__get` returns, unless it has a public property `name` (see getMagicMethods()). Also
     * what the providers give (see addAttributeProvider()). For a key read, `name{}`, only what `offsetGet` returns.
     *
     * For an object whose class the analysis can't tell, null, what Twig gives for the attribute of an object of any class
     * (see getAnyObjectAttribute()).
     *
     * Null if Twig gives none of them. The property of a class specialized by instance gives none: what an object of it
     * holds is in the object, which the variable holds.
     */
    private static function getObjectAttribute(Codebase $codebase, TaintFlowGraph $graph, ?TNamedObject $object, string $attribute): ?DataFlowNode
    {
        if (null === $object) {
            return self::getAnyObjectAttribute($codebase, $graph, $attribute);
        }

        $storage = $codebase->classlike_storage_provider->get($object->value);
        $key = $storage->name.' '.$attribute;
        if (\array_key_exists($key, self::$objectAttributes)) {
            return self::$objectAttributes[$key];
        }

        $sources = [];
        $isProperty = false;
        [$name, $isMethodCall, $isKey] = self::parseAttribute($attribute);
        if (null === $name && !$isKey) {
            // any of its public properties and methods
            foreach (self::getPublicAttributes($codebase, $storage) as $publicAttribute) {
                $source = self::getObjectAttribute($codebase, $graph, $object, $publicAttribute);
                if (null !== $source) {
                    $sources[] = $source;
                }
            }
        } elseif (null !== $name && !$isKey) {
            $isProperty = !$isMethodCall && null !== self::getPublicProperty($codebase, $storage, $name);
            if (!$isMethodCall && !$storage->specialize_instance && ($isProperty || isset($storage->pseudo_property_get_types['$'.$name]))) {
                // the node of the property a PHP fetch on an object of the class reads
                $propertyNode = DataFlowNode::getForPropertyFetch($storage->name.'::$'.$name);
                $graph->addNode($propertyNode);
                $sources[] = $propertyNode;
            }

            foreach ($isProperty ? [] : self::getAttributeMethods($codebase, $storage, $name) as [$methodName, $declaringMethodId, $method]) {
                $sources = [...$sources, ...self::getMethodReturns($codebase, $graph, $storage, $methodName, $declaringMethodId, $method)];
            }
        }

        foreach (self::getMagicMethods($codebase, $storage, $attribute) as [$methodName, $declaringMethodId, $method]) {
            $sources = [
                ...$sources,
                ...self::getMethodReturns($codebase, $graph, $storage, $methodName, $declaringMethodId, $method),
                ...self::getMagicReads($codebase, $graph, $storage, $methodName, $method, $attribute),
            ];
        }

        foreach (self::getProvidedAttributes($codebase, $graph, $storage, $attribute) as [$source]) {
            $graph->addNode($source);
            $sources[] = $source;
        }

        if ([] === $sources) {
            return self::$objectAttributes[$key] = null;
        }

        if ($isProperty && 1 === \count($sources)) {
            return self::$objectAttributes[$key] = $sources[0];
        }

        $node = DataFlowNode::getForPropertyFetch($storage->name.'.'.$attribute);
        $graph->addNode($node);
        foreach ($sources as $source) {
            $graph->addPath($source, $node, 'arg');
        }

        return self::$objectAttributes[$key] = $node;
    }

    /**
     * The node of what Twig gives for the attribute $attribute (`name`, or `name()` for a method call) of an object
     * whose class the analysis can't tell: what it gives from an object of any class (see getObjectAttribute()). All
     * such objects share it, so that the taints of the classes having the attribute are linked to it once.
     */
    private static function getAnyObjectAttribute(Codebase $codebase, TaintFlowGraph $graph, string $attribute): DataFlowNode
    {
        if (isset(self::$anyObjectAttributes[$attribute])) {
            return self::$anyObjectAttributes[$attribute];
        }

        [$name, $isMethodCall, $isKey] = self::parseAttribute($attribute);

        $sources = [];
        $properties = $isMethodCall || $isKey ? [] : self::getPropertyClasses($codebase);
        foreach (null === $name ? $properties : [$name => $properties[$name] ?? []] as $propertyName => $classes) {
            foreach ($classes as $class) {
                $sources[] = DataFlowNode::getForPropertyFetch($class.'::$'.$propertyName);
            }
        }

        $methodsByName = self::getMethodsByName($codebase);
        $magicNames = $isKey ? ['offsetget'] : ($isMethodCall ? ['__call'] : ['offsetget', '__get', '__call']);
        $methodNames = $magicNames;
        if (!$isKey) {
            $lowercaseName = strtolower($name ?? '');
            $methodNames = [...$magicNames, ...null === $name
                ? array_diff(array_keys($methodsByName), ['offsetget', '__get', '__call'])
                : array_diff([$lowercaseName, 'get'.$lowercaseName, 'is'.$lowercaseName, 'has'.$lowercaseName], $magicNames)];
        }

        $magicMethods = [];
        foreach ($methodNames as $methodName) {
            $isMagic = \in_array($methodName, $magicNames, true);
            $isDirect = !$isKey && null !== $name && $methodName === strtolower($name);
            foreach ($methodsByName[$methodName] ?? [] as [$methodId, $method, $class]) {
                if ($isMagic && !$isDirect && !self::isMagicMethodCalled($codebase->classlike_storage_provider->get($class), $methodName)) {
                    continue;
                }

                $sources[] = DataFlowNode::getForMethodReturn($methodId, $method, self::getCallSpecialization($codebase, $graph, $method, $method->location));
                if ($isMagic) {
                    $magicMethods[$methodId] = $method;
                }
            }
        }

        foreach (self::getMagicReaders($codebase) as [$storage, $methodName, $method]) {
            if (\in_array($methodName, $magicNames, true)) {
                $sources = [...$sources, ...self::getMagicReads($codebase, $graph, $storage, $methodName, $method, $attribute)];
            }
        }

        $sources = [...$sources, ...array_column(self::getProvidedAttributes($codebase, $graph, null, $attribute), 0)];

        $node = DataFlowNode::getForPropertyFetch(self::ANY_OBJECT.'.'.$attribute);
        $graph->addNode($node);
        foreach ($sources as $source) {
            $graph->addNode($source);
            $graph->addPath($source, $node, 'arg');
        }

        if (null === $name) {
            $nameNode = self::getAttributeNameNode(self::ANY_OBJECT, $attribute);
            $graph->addNode($nameNode);
            self::callWithAttributeName($codebase, $graph, $nameNode, $magicMethods, $node);
        }

        return self::$anyObjectAttributes[$attribute] = $node;
    }

    /**
     * The magic methods Twig may call giving something by their `@psalm-flow` annotations (see getMagicReads()), of
     * every class: a class inheriting one has properties of its own.
     *
     * @return list<array{ClassLikeStorage, lowercase-string, MethodStorage}>
     */
    private static function getMagicReaders(Codebase $codebase): array
    {
        if (null !== self::$magicReaders) {
            return self::$magicReaders;
        }

        self::$magicReaders = [];
        foreach ($codebase->classlike_storage_provider::getAll() as $storage) {
            foreach ($storage->is_trait ? [] : ['offsetget', '__get', '__call'] as $methodName) {
                $declaringMethodId = $storage->declaring_method_ids[$methodName] ?? null;
                $method = null === $declaringMethodId ? null : $codebase->methods->getStorage($declaringMethodId);
                if (null !== $method && ([] !== $method->taint_property_reads || [] !== $method->taint_store_reads) && self::isMagicMethodCalled($storage, $methodName)) {
                    self::$magicReaders[] = [$storage, $methodName, $method];
                }
            }
        }

        return self::$magicReaders;
    }

    /**
     * The classes whose objects have a public or a magic property, by its name, but for those specialized by instance:
     * what an object of them holds is in the object.
     *
     * @return array<string, list<string>>
     */
    private static function getPropertyClasses(Codebase $codebase): array
    {
        if (null !== self::$propertyClasses) {
            return self::$propertyClasses;
        }

        self::$propertyClasses = [];
        foreach ($codebase->classlike_storage_provider::getAll() as $storage) {
            if ($storage->is_trait || $storage->specialize_instance) {
                continue;
            }

            $names = [];
            foreach ($storage->declaring_property_ids as $name => $_) {
                if (null !== self::getPublicProperty($codebase, $storage, $name)) {
                    $names[$name] = true;
                }
            }

            foreach ($storage->pseudo_property_get_types as $name => $_) {
                $names[ltrim($name, '$')] = true;
            }

            foreach ($names as $name => $_) {
                self::$propertyClasses[$name][] = $storage->name;
            }
        }

        return self::$propertyClasses;
    }

    /**
     * The attributes Twig may give for an attribute of an object of the class of $storage whose name is only known
     * when rendering (see getObjectAttribute()): `name` for each public property and magic property, `name()` for
     * each public method (see getAttributePath()).
     *
     * @return list<string>
     */
    private static function getPublicAttributes(Codebase $codebase, ClassLikeStorage $storage): array
    {
        $attributes = [];
        foreach ($storage->declaring_property_ids as $name => $_) {
            if (null !== self::getPublicProperty($codebase, $storage, $name)) {
                $attributes[] = self::escapeAttributeName($name);
            }
        }

        foreach ($storage->pseudo_property_get_types as $name => $_) {
            $attributes[] = self::escapeAttributeName(ltrim($name, '$'));
        }

        foreach ($storage->declaring_method_ids as $methodName => $declaringMethodId) {
            if (ClassLikeAnalyzer::VISIBILITY_PUBLIC === $codebase->methods->getStorage($declaringMethodId)->visibility) {
                $attributes[] = $methodName.'()';
            }
        }

        return array_values(array_unique($attributes));
    }

    /**
     * The public, non-static property $name of the class of $storage, which Twig reads for the attribute `name`.
     *
     * @psalm-capabilities read-props
     */
    private static function getPublicProperty(Codebase $codebase, ClassLikeStorage $storage, string $name): ?PropertyStorage
    {
        $declaringClass = $storage->declaring_property_ids[$name] ?? null;
        $property = null === $declaringClass ? null : $codebase->classlike_storage_provider->get($declaringClass)->properties[$name] ?? null;

        return null !== $property && ClassLikeAnalyzer::VISIBILITY_PUBLIC === $property->visibility && !$property->is_static ? $property : null;
    }

    /**
     * The public methods Twig may call for the attribute `name` of an object of the class of $storage: `name`, or
     * else `getName`, `isName` and `hasName`. With their lowercase name and the id of the method declaring them.
     *
     * @return list<array{lowercase-string, MethodIdentifier, MethodStorage}>
     *
     * @psalm-capabilities read-props
     */
    private static function getAttributeMethods(Codebase $codebase, ClassLikeStorage $storage, string $name): array
    {
        $name = strtolower($name);
        $methods = [];
        foreach ([$name, 'get'.$name, 'is'.$name, 'has'.$name] as $methodName) {
            $declaringMethodId = $storage->declaring_method_ids[$methodName] ?? null;
            $method = null === $declaringMethodId ? null : $codebase->methods->getStorage($declaringMethodId);
            if (null === $declaringMethodId || null === $method || ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $method->visibility) {
                continue;
            }

            $methods[] = [$methodName, $declaringMethodId, $method];
            if ($name === $methodName) {
                break;
            }
        }

        return $methods;
    }

    /**
     * The magic methods Twig may call for the attribute $attribute of a chain (see getAttributePath()) of an object of
     * the class of $storage: but for a method call, `offsetGet`, which Twig calls first for an ArrayAccess having the
     * key, and, but for a key read too, `__get`, unless it has a public property of the name, and `__call`, if it has no
     * such property and no method Twig calls for the attribute (see getAttributeMethods()). Twig only calls `__get` if
     * `__isset` says there is the property, so not for a class without it whose descendants don't have it either. With
     * their lowercase name and the id of the method declaring them.
     *
     * @return list<array{lowercase-string, MethodIdentifier, MethodStorage}>
     */
    private static function getMagicMethods(Codebase $codebase, ClassLikeStorage $storage, string $attribute): array
    {
        [$name, $isMethodCall, $isKey] = self::parseAttribute($attribute);
        $isProperty = null !== $name && !$isMethodCall && !$isKey && null !== self::getPublicProperty($codebase, $storage, $name);

        $methodNames = [];
        if (!$isMethodCall && self::isMagicMethodCalled($storage, 'offsetget')) {
            $methodNames[] = 'offsetget';
        }

        if (!$isMethodCall && !$isKey && !$isProperty && isset($storage->declaring_method_ids['__get']) && self::isMagicMethodCalled($storage, '__get')) {
            $methodNames[] = '__get';
        }

        if (!$isKey && !$isProperty && (null === $name || [] === self::getAttributeMethods($codebase, $storage, $name))) {
            $methodNames[] = '__call';
        }

        $methods = [];
        foreach ($methodNames as $methodName) {
            $declaringMethodId = $storage->declaring_method_ids[$methodName] ?? null;
            if (null !== $declaringMethodId) {
                $methods[] = [$methodName, $declaringMethodId, $codebase->methods->getStorage($declaringMethodId)];
            }
        }

        return $methods;
    }

    /**
     * Whether the objects of the class or of the interface of $storage are ArrayAccess ones.
     *
     * @psalm-mutation-free
     */
    private static function isArrayAccess(ClassLikeStorage $storage): bool
    {
        return 'arrayaccess' === strtolower($storage->name) || isset($storage->class_implements['arrayaccess']) || isset($storage->parent_interfaces['arrayaccess']);
    }

    /**
     * Whether Twig calls the magic method $methodName of an object of the class of $storage, which has it: `offsetGet`
     * only if the class, or one extending it, is an ArrayAccess, and `__get` only if the class, or one extending it,
     * has a method `__isset`.
     */
    private static function isMagicMethodCalled(ClassLikeStorage $storage, string $methodName): bool
    {
        if ('offsetget' === $methodName) {
            foreach ([$storage, ...self::getDescendants($storage->name)] as $class) {
                if (self::isArrayAccess($class)) {
                    return true;
                }
            }

            return false;
        }

        if ('__get' !== $methodName) {
            return true;
        }

        foreach ([$storage, ...self::getDescendants($storage->name)] as $class) {
            if (isset($class->declaring_method_ids['__isset'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * The nodes of what $method, the magic method $methodName of the class of $storage, gives for the attribute
     * $attribute, its first argument, by its `@psalm-flow` annotations, as Psalm does for a PHP call: what it reads of
     * the properties of its object (`$this->$name -> return`) and of keyed stores (`Store::$data[$name] -> return`).
     *
     * @return list<DataFlowNode>
     */
    private static function getMagicReads(Codebase $codebase, TaintFlowGraph $graph, ClassLikeStorage $storage, string $methodName, MethodStorage $method, string $attribute): array
    {
        [$name] = self::parseAttribute($attribute);
        $label = $storage->name.'::'.$methodName.'('.($name ?? self::ANY_ATTRIBUTE).')';
        $reads = [];
        foreach ($method->taint_property_reads as $read) {
            $property = DataFlowNode::getForPropertyFetch($label.' property');
            // a property whose name the analysis can't tell can be any of them
            $names = null !== $name && 0 === $read['name'] ? [$name] : [$name ?? self::ANY_ATTRIBUTE, ...array_keys($storage->declaring_property_ids), ...array_map(
                static fn (string $pseudoProperty): string => ltrim($pseudoProperty, '$'),
                array_keys($storage->pseudo_property_get_types),
            )];
            foreach (array_unique($names) as $propertyName) {
                ReceiverPropertyTaints::addReadOfThis($codebase, $graph, $storage->name, $propertyName, $property, new PsalmContext());
            }

            $node = DataFlowNode::getForPropertyFetch($label.' property '.$read['path_type']);
            $graph->addNode($node);
            $graph->addPath($property, $node, $read['path_type']);
            $reads[$node->id] = $node;
        }

        foreach ($method->taint_store_reads as $read) {
            $node = DataFlowNode::getForPropertyFetch($label.' store '.$read['store'].' '.$read['path_type']);
            $graph->addNode($node);
            TaintStore::addRead($graph, $read['store'], [null !== $name && 0 === $read['key'] ? [true, $name] : [false, '']], $node, $read['path_type']);
            $reads[$node->id] = $node;
        }

        return array_values($reads);
    }

    /**
     * Makes the attributes Twig reads of objects also give what $provider gives for them: what Twig reads through code
     * the analysis can't follow, like a magic `__get` calling a method named after the attribute.
     *
     * @param class-string<AttributeProviderInterface> $provider
     *
     * @psalm-api
     */
    public static function addAttributeProvider(string $provider): void
    {
        self::$attributeProviders[$provider] = true;
    }

    /**
     * What the providers give for the attribute $attribute of a chain (see getAttributePath()) of an object of the class
     * of $storage, or of any class if it is null (see AttributeProviderInterface). An ArrayAccess gives for a key what
     * they give for the attribute of its name.
     *
     * @return list<array{DataFlowNode, Union|null}>
     */
    private static function getProvidedAttributes(Codebase $codebase, TaintFlowGraph $graph, ?ClassLikeStorage $storage, string $attribute): array
    {
        [$name, $isMethodCall, $isKey] = self::parseAttribute($attribute);
        if ($isKey && null !== $storage && !self::isArrayAccess($storage)) {
            return [];
        }

        $sources = [];
        foreach (self::$attributeProviders as $provider => $_) {
            $sources = [...$sources, ...$provider::getAttributeSources($codebase, $graph, $storage, ($name ?? self::ANY_ATTRIBUTE).($isMethodCall ? '()' : ''))];
        }

        return $sources;
    }

    /**
     * The types of what Twig gives for the attribute $attribute of a chain (see getAttributePath()) of $object (see
     * getObjectAttribute()): the declared type of the public property, or else of the magic property and the declared
     * return types of the methods, the declared return types of the magic methods and the types the providers give, with
     * the type arguments of $object. Anything, if it isn't declared. For `name[]`, the types of the items of these types
     * (see getItemTypes()).
     *
     * @return list<Union>
     */
    private static function getAttributeTypes(Codebase $codebase, TaintFlowGraph $graph, TNamedObject $object, string $attribute): array
    {
        $key = strtolower($object->getId()).' '.$attribute;
        if (isset(self::$attributeTypes[$key])) {
            return self::$attributeTypes[$key];
        }

        $storage = $codebase->classlike_storage_provider->get($object->value);
        $isItem = str_ends_with($attribute, '[]');
        $attribute = $isItem ? substr($attribute, 0, -2) : $attribute;
        [$name, $isMethodCall, $isKey] = self::parseAttribute($attribute);

        $attributeTypes = [];
        $types = [];
        $property = null === $name || $isMethodCall || $isKey ? null : self::getPublicProperty($codebase, $storage, $name);
        if (null !== $property) {
            $types[] = $property->type;
        } elseif (null === $name && !$isKey) {
            // those of any of its public properties and methods
            foreach (self::getPublicAttributes($codebase, $storage) as $publicAttribute) {
                $attributeTypes = [...$attributeTypes, ...self::getAttributeTypes($codebase, $graph, $object, $publicAttribute.($isItem ? '[]' : ''))];
            }
        } elseif (null !== $name && !$isKey) {
            if (!$isMethodCall && isset($storage->pseudo_property_get_types['$'.$name])) {
                $types[] = $storage->pseudo_property_get_types['$'.$name];
            }

            foreach (self::getAttributeMethods($codebase, $storage, $name) as [, , $method]) {
                $types[] = $method->return_type;
            }
        }

        foreach (self::getMagicMethods($codebase, $storage, $attribute) as [, , $method]) {
            $types[] = $method->return_type;
        }

        $types = [...$types, ...array_column(self::getProvidedAttributes($codebase, $graph, $storage, $attribute), 1)];
        foreach ($types as $type) {
            foreach (null === $type ? [Type::getMixed()] : self::replaceTypeParameters($codebase, $type, $object, $storage) as $attributeType) {
                $attributeTypes = [...$attributeTypes, ...$isItem ? self::getItemTypes($codebase, $attributeType) : [$attributeType]];
            }
        }

        return self::$attributeTypes[$key] = $attributeTypes;
    }

    /**
     * The types $type, declared by the class of $storage or by one it extends, stands for with the type arguments
     * $object, of the class, gives the type parameters of these classes: one for each of its atomic types and of those of
     * the branches of its conditional types, as a type only holds one array.
     *
     * @return list<Union>
     */
    private static function replaceTypeParameters(Codebase $codebase, Union $type, TNamedObject $object, ClassLikeStorage $storage): array
    {
        $arguments = [];
        foreach ($object instanceof TGenericObject ? array_keys($storage->template_types ?? []) : [] as $offset => $name) {
            if (isset($object->type_params[$offset])) {
                $arguments[$name][$storage->name] = $object->type_params[$offset];
            }
        }

        foreach ($storage->template_extended_params ?? [] as $class => $parameters) {
            foreach ($parameters as $name => $argument) {
                $arguments[$name][$class] = $argument;
            }
        }

        $types = [];
        foreach (self::getAtomics($codebase, $type, false) as $atomic) {
            $atomicType = new Union([$atomic]);
            // an argument can be a type parameter of the class extending the one it is given to
            foreach ([] === $arguments ? [] : [$storage->name, ...array_keys($storage->template_extended_params ?? [])] as $_) {
                $replaced = TemplateInferredTypeReplacer::replace($atomicType, new TemplateResult([], $arguments), $codebase);
                if ($replaced->getId() === $atomicType->getId()) {
                    break;
                }
                $atomicType = $replaced;
            }
            $types[] = $atomicType;
        }

        return $types;
    }

    /**
     * The atomic types of $type, with those of the branches of its conditional types and, if $withBounds, of the bounds
     * of its template parameters instead of them, and the types the type variables of what Psalm infers stand for.
     *
     * @return non-empty-list<Type\Atomic>
     */
    private static function getAtomics(Codebase $codebase, Union $type, bool $withBounds = true): array
    {
        $atomics = [];
        foreach (TypeVariableTracker::resolveTypeVariables($type, $codebase)->getAtomicTypes() as $atomic) {
            $atomics = [...$atomics, ...match (true) {
                $atomic instanceof TConditional => [...self::getAtomics($codebase, $atomic->if_type, $withBounds), ...self::getAtomics($codebase, $atomic->else_type, $withBounds)],
                $withBounds && $atomic instanceof TTemplateParam => self::getAtomics($codebase, $atomic->as),
                default => [$atomic],
            }];
        }

        return $atomics;
    }

    /**
     * The types of the items of the arrays, the iterables and the traversable objects of $type, which a loop over it
     * gives: for a traversable object, the type parameter its class gives the TValue of Traversable (see
     * getTraversableValueType()). Anything, if the analysis can't tell it.
     *
     * @return list<Union>
     */
    private static function getItemTypes(Codebase $codebase, Union $type): array
    {
        $items = [];
        foreach (self::getAtomics($codebase, $type) as $atomic) {
            if ($atomic instanceof TArray || $atomic instanceof TIterable) {
                $items[] = $atomic->type_params[1];
            } elseif ($atomic instanceof TKeyedArray) {
                $items[] = $atomic->getGenericValueType();
            } elseif ($atomic instanceof TNamedObject) {
                $hasKnown = false;
                foreach ([$atomic->setIntersectionTypes([]), ...array_values($atomic->extra_types)] as $part) {
                    foreach ($part instanceof TTemplateParam ? self::getAtomics($codebase, $part->as) : [$part] as $object) {
                        if (!$object instanceof TNamedObject || !$codebase->classOrInterfaceExists($object->value)) {
                            continue;
                        }
                        $hasKnown = true;
                        if ('traversable' === strtolower($object->value) || $codebase->classExtendsOrImplements($object->value, \Traversable::class) || $codebase->interfaceExtends($object->value, \Traversable::class)) {
                            $items = [...$items, ...(self::getTraversableValueTypes($codebase, $object) ?: [Type::getMixed()])];
                        }
                    }
                }
                if (!$hasKnown) {
                    $items[] = Type::getMixed();
                }
            } elseif (self::mayBeObject($atomic)) {
                $items[] = Type::getMixed();
            }
        }

        return $items;
    }

    /**
     * Whether a value of the type $atomic may be an object of any class: an iterable is only read through a loop.
     *
     * @psalm-pure
     */
    private static function mayBeObject(Type\Atomic $atomic): bool
    {
        return !$atomic instanceof Scalar
            && !$atomic instanceof TNull
            && !$atomic instanceof TVoid
            && !$atomic instanceof TNever
            && !$atomic instanceof TResource
            && !$atomic instanceof TClosedResource
            && !$atomic instanceof TArray
            && !$atomic instanceof TKeyedArray
            && !$atomic instanceof TClassStringMap
            && !$atomic instanceof TIterable;
    }

    /**
     * The types $object, of a class implementing Traversable, gives the TValue of Traversable: the type parameter of
     * the class it stands for, or the type its class gives it, with the type arguments of $object. Not merely its last
     * type parameter, which can be a purity template (`ArrayIterator<TKey, TValue, TStorage>`). None if the analysis
     * can't tell it.
     *
     * @return list<Union>
     */
    private static function getTraversableValueTypes(Codebase $codebase, TNamedObject $object): array
    {
        $storage = $codebase->classlike_storage_provider->get($object->value);
        if ('traversable' === strtolower($storage->name)) {
            $offset = array_search('TValue', array_keys($storage->template_types ?? []), true);
            $value = false === $offset || !$object instanceof TGenericObject ? null : $object->type_params[$offset] ?? null;

            return null === $value ? [] : [$value];
        }

        $value = $storage->template_extended_params['Traversable']['TValue'] ?? null;

        return null === $value ? [] : self::replaceTypeParameters($codebase, $value, $object, $storage);
    }

    /**
     * The objects of $types, the types of the attributes of $receiver if it is given, once each: null for an object
     * whose class the analysis can't tell. An object of an intersection is of each of its classes the analysis can tell.
     *
     * @param list<Union> $types
     *
     * @return list<TNamedObject|null>
     */
    private static function getObjects(Codebase $codebase, array $types, ?TNamedObject $receiver = null): array
    {
        $objects = [];
        foreach ($types as $type) {
            foreach (self::getAtomics($codebase, $type) as $atomic) {
                if (!$atomic instanceof TNamedObject) {
                    if (self::mayBeObject($atomic)) {
                        $objects[] = null;
                    }
                    continue;
                }

                $known = [];
                foreach ([$atomic->setIntersectionTypes([]), ...array_values($atomic->extra_types)] as $part) {
                    foreach ($part instanceof TTemplateParam ? self::getAtomics($codebase, $part->as) : [$part] as $object) {
                        if (!$object instanceof TNamedObject) {
                            continue;
                        }

                        // the object having the attribute, or the parent of its class
                        $class = strtolower($object->value);
                        if (null !== $receiver && (
                            \in_array($class, ['static', 'self', '$this'], true)
                            || ($object->is_static && (0 === strcasecmp($receiver->value, $object->value) || $codebase->classExtendsOrImplements($receiver->value, $object->value) || $codebase->interfaceExtends($receiver->value, $object->value)))
                        )) {
                            $object = $receiver;
                        } elseif (null !== $receiver && 'parent' === $class) {
                            $object = new TNamedObject($codebase->classlike_storage_provider->get($receiver->value)->parent_class ?? 'parent');
                        }

                        if ($codebase->classlike_storage_provider->has($object->value)) {
                            $known[] = $object;
                        }
                    }
                }
                $objects = [...$objects, ...[] === $known ? [null] : $known];
            }
        }

        return self::uniqueObjects($objects);
    }

    /**
     * The objects $objects, once each: only one of any class, which stands for all the others, if it is one of them.
     *
     * @param list<TNamedObject|null> $objects
     *
     * @return list<TNamedObject|null>
     */
    private static function uniqueObjects(array $objects): array
    {
        $unique = [];
        foreach ($objects as $object) {
            if (null === $object) {
                return [null];
            }
            $unique[strtolower($object->getId())] = $object;
        }

        return array_values($unique);
    }

    /**
     * The nodes of what a PHP call of the method $methodName on an object of the class of $storage returns: those of
     * the method and of its overrides. If there are more than MAX_CALLED_METHODS of them, the overrides return through a
     * node all the attributes calling the method share: linking each of them to the bodies of many classes makes the
     * resolution of the taint graph explode.
     *
     * A method whose calls Psalm specializes returns to each PHP call what that call gives it (see
     * getCallSpecialization()), so the attribute takes its return specialized to a call of its own: at the
     * declaration of the method, where there is no PHP call, and which no argument is given to. It returns what the
     * method returns of its own, without what the PHP calls give the method. The call of a template gives its
     * arguments to the method through a call specialized to it (see getMethodCallTaintDestination()).
     *
     * @return non-empty-list<DataFlowNode>
     */
    private static function getMethodReturns(Codebase $codebase, TaintFlowGraph $graph, ClassLikeStorage $storage, string $methodName, MethodIdentifier $declaringMethodId, MethodStorage $method): array
    {
        $key = $storage->name.'::'.$methodName;
        if (isset(self::$methodReturns[$key])) {
            return self::$methodReturns[$key];
        }

        $casedName = $method->cased_name ?? $methodName;
        $specialization = self::getCallSpecialization($codebase, $graph, $method, $method->location);
        $return = DataFlowNode::getForMethodReturn($storage->name.'::'.$casedName, $method, $specialization);
        $graph->addNode($return);
        if (strtolower($storage->name) !== strtolower($declaringMethodId->fq_class_name)) {
            // an inherited method, linked like Psalm links it for a PHP call
            $declaringReturn = DataFlowNode::getForMethodReturn($codebase->methods->getCasedMethodId($declaringMethodId), $method, $specialization);
            $graph->addNode($declaringReturn);
            $graph->addPath($declaringReturn, $return, 'parent');
        }

        $overrides = [];
        foreach (self::getOverrides($storage, $methodName) as $overrideId => $override) {
            $overrides[] = $overrideReturn = DataFlowNode::getForMethodReturn($overrideId, $override, self::getCallSpecialization($codebase, $graph, $override, $override->location));
            $graph->addNode($overrideReturn);
        }

        if (self::MAX_CALLED_METHODS <= \count($overrides)) {
            $shared = DataFlowNode::getForPropertyFetch($storage->name.'::'.$casedName.' overrides');
            $graph->addNode($shared);
            foreach ($overrides as $overrideReturn) {
                $graph->addPath($overrideReturn, $shared, 'arg');
            }
            $overrides = [$shared];
        }

        return self::$methodReturns[$key] = [$return, ...$overrides];
    }

    /**
     * The methods $methodName of the classes extending or implementing the class of $storage, by method id.
     *
     * @return array<string, MethodStorage>
     */
    private static function getOverrides(ClassLikeStorage $storage, string $methodName): array
    {
        $overrides = [];
        foreach ($storage->final ? [] : self::getDescendants($storage->name) as $descendant) {
            $override = $descendant->methods[$methodName] ?? null;
            if (null !== $override && !$override->abstract) {
                $overrides[$descendant->name.'::'.($override->cased_name ?? $methodName)] = $override;
            }
        }

        return $overrides;
    }

    /**
     * The classes extending or implementing $class.
     *
     * @return list<ClassLikeStorage>
     */
    private static function getDescendants(string $class): array
    {
        if (null === self::$descendants) {
            self::$descendants = [];
            foreach (ClassLikeStorageProvider::getAll() as $storage) {
                foreach ([...$storage->parent_classes, ...$storage->class_implements] as $ancestor => $_) {
                    self::$descendants[$ancestor][] = $storage;
                }
            }
        }

        return self::$descendants[strtolower($class)] ?? [];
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
     * The variables a template reads from the context it is rendered with: those it reads, and those the templates it
     * gives its context to read (by `include`, `embed`, `extends` or `include()`). A variable it also sets is one of
     * them, as it may read it before. Also the chains of attributes of variables these templates read (see
     * getAttributePath()): `[name]` for `variable.name`, `[name()]` for `variable.name(...)`, `[name(), next]` for
     * `variable.name(...).next`. Through a variable set to a chain, or looping over one, they are chains of the
     * variable of the chain: `[manager, name]` for `{% set m = variable.manager %}{{ m.name }}`, and `[items[], name]`
     * for `{% for i in variable.items %}{{ i.name }}{% endfor %}`, `items[]` standing for the items of what `items`
     * gives (see taintAssignmentFromSources()). So are the chains a template it gives such a variable to reads, by its
     * context or by a key of `with`: `[items[], name]` for `{% for i in variable.items %}{% include 'part' %}{% endfor %}`
     * if `part` reads `i.name`, and also those of the items of the chain, as the included template may loop over the
     * variable: `[users, name]` and `[users[], name]` for `{% include 'part' with {users: variable.users} %}` if `part`
     * reads `u.name` in `{% for u in users %}`. So are the chains a macro of the template reads of the objects of
     * the chains its calls give it: `[users, name]` and `[users[], name]` for `{{ _self.list(variable.users) }}` if
     * `list` reads `u.name` in `{% for u in users %}`. The template is read as a whole: a variable stands for any
     * chain it is set to, wherever it is read.
     *
     * @return array{variables: list<string>, attributes: list<non-empty-list<string>>}
     */
    private static function getTemplateReads(Environment $twig, string $templateName): array
    {
        if (isset(self::$templateReads[$templateName])) {
            return self::$templateReads[$templateName];
        }

        // a template including itself reads nothing else
        self::$templateReads[$templateName] = ['variables' => [], 'attributes' => []];

        try {
            $tree = $twig->parse($twig->tokenize($twig->getLoader()->getSourceContext($templateName)));
        } catch (Error) {
            // a template the analysis can't find, as the loader has no namespaces, or can't parse, which its own analysis
            // reports (see TemplateFileAnalyzer::analyze())
            return self::$templateReads[$templateName];
        }

        $read = [];
        $attributes = [];
        /** @var array<string, array<string, non-empty-list<string>>> $chains variable set by the template => the chains of attributes of other variables it is set to or loops over */
        $chains = [];
        /** @var array<array-key, ModuleNode> $embeddedTemplates the templates embedded in the templates read, by index: each one is read where its `embed` displays it */
        $embeddedTemplates = [];
        /** @var list<Node> $macroArguments the arguments of the calls of the macros of the template */
        $macroArguments = [];
        $imports = self::getMacroImports($tree, $templateName);
        $macros = [];
        foreach ($tree->hasNode('macros') ? $tree->getNode('macros') : [] as $macro) {
            if ($macro instanceof MacroNode) {
                $macros[(string) $macro->getAttribute('name')] = $macro;
            }
        }
        self::$templateMacros[$templateName] = $macros;
        /**
         * The chains of attributes of variables of the context giving the objects of $value, a variable or a chain of
         * attributes of one: those giving the objects of the variable, followed by the chain.
         *
         * @return list<list<string>>
         */
        $getChains = static function (Node $value) use (&$chains): array {
            $objects = self::getObjectsPath($value);

            return null === $objects ? [] : array_map(
                static fn (array $prefix): array => [...$prefix, ...$objects[1]],
                [[], ...array_values($chains[(string) $objects[0]->getAttribute('name')] ?? [])],
            );
        };
        /**
         * Reads the chains $paths of the objects the chains $prefixes give.
         *
         * @param iterable<list<string>>       $prefixes
         * @param list<non-empty-list<string>> $paths
         */
        $addAttributes = static function (iterable $prefixes, array $paths) use (&$attributes): void {
            foreach ($prefixes as $prefix) {
                foreach ($paths as $path) {
                    $chain = [...$prefix, ...$path];
                    if (\count($chain) <= self::MAX_ATTRIBUTE_DEPTH) {
                        $attributes[implode('.', $chain)] = $chain;
                    }
                }
            }
        };
        /**
         * Reads the chains $paths an included template reads of the objects the chains $prefixes give, and of their
         * items: the template may loop over a variable it is given (see includeTemplate()).
         *
         * @param iterable<list<string>>       $prefixes
         * @param list<non-empty-list<string>> $paths
         */
        $addIncludedAttributes = static function (iterable $prefixes, array $paths) use ($addAttributes): void {
            foreach ($prefixes as $prefix) {
                $addAttributes([$prefix], $paths);
                if ([] !== $prefix) {
                    $prefix[] = array_pop($prefix).'[]';
                    $addAttributes([$prefix], $paths);
                }
            }
        };
        $assign = static function (Node $variable, Node $value, bool $isItem) use (&$chains, $getChains): void {
            if (!$variable instanceof NameExpression) {
                return;
            }

            foreach ($getChains($value) as $chain) {
                // a variable set to a variable, or looping over one, has its attributes: only a chain is a prefix, if
                // it leaves room for one more attribute
                if ([] === $chain || self::MAX_ATTRIBUTE_DEPTH <= \count($chain)) {
                    continue;
                }

                if ($isItem) {
                    $chain[] = array_pop($chain).'[]';
                }

                $chains[(string) $variable->getAttribute('name')][implode('.', $chain)] = $chain;
            }
        };
        $collect = static function (Node $node) use (&$collect, &$read, &$chains, &$embeddedTemplates, &$macroArguments, $getChains, $addAttributes, $addIncludedAttributes, $assign, $twig, $imports, $templateName): void {
            if ($node instanceof NameExpression && !$node instanceof AssignNameExpression) {
                $read[(string) $node->getAttribute('name')] = true;
            }

            if ($node instanceof SetNode && !$node->getAttribute('capture')) {
                // like TaintAnalysisVisitor, several names are given one value each, a single name the whole value
                $names = $node->getNode('names');
                $values = 1 < \count($names) ? iterator_to_array($node->getNode('values')) : [$node->getNode('values')];
                foreach ($names as $i => $name) {
                    if (isset($values[$i])) {
                        $assign($name, $values[$i], false);
                    }
                }
            }

            if ($node instanceof ForNode) {
                $assign($node->getNode('value_target'), $node->getNode('seq'), true);
            }

            // the parameters of an arrow function given to a call hold the objects of the other arguments of the call,
            // of the value it filters or tests or of the object it is a method of, and of their items (see
            // callArrowArguments())
            $arrows = [];
            $given = [];
            foreach (['node', 'left', 'right', 'arguments'] as $name) {
                $child = $node->hasNode($name) ? $node->getNode($name) : null;
                foreach (null === $child ? [] : ('arguments' === $name ? $child : [$child]) as $value) {
                    if ($value instanceof ArrowFunctionExpression) {
                        $arrows[] = $value;
                    } else {
                        $given[] = $value;
                    }
                }
            }

            foreach ($arrows as $arrow) {
                foreach ($arrow->getNode('names') as $parameter) {
                    foreach ($given as $value) {
                        $assign($parameter, $value, true);
                        $assign($parameter, $value, false);
                    }
                }
            }

            $called = $node instanceof MacroReferenceExpression ? self::getCalledMacro($twig, $node, $imports, $templateName) : null;
            if (null !== $called) {
                $arguments = $node->getNode('arguments');
                foreach ($arguments instanceof ArrayExpression ? $arguments->getKeyValuePairs() : [] as ['value' => $value]) {
                    // the items of an array unpacked into the arguments are arguments
                    $unpacked = $value instanceof SpreadUnary ? $value->getNode('node') : null;
                    $values = $unpacked instanceof ArrayExpression
                        ? array_column($unpacked->getKeyValuePairs(), 'value')
                        : [$unpacked ?? $value];
                    foreach ($values as $argument) {
                        if ($called[0] === $templateName) {
                            $macroArguments[] = $argument;
                        } else {
                            // a macro of another template reads what that template reads
                            $addIncludedAttributes($getChains($argument), self::getTemplateReads($twig, $called[0])['attributes']);
                        }
                    }
                }
            }

            $path = $node instanceof GetAttrExpression ? self::getAttributePath($node) : null;
            if (null !== $path) {
                $addAttributes($getChains($path[0]), [$path[1]]);
            }

            if ($node instanceof ModuleNode) {
                foreach ($node->getAttribute('embedded_templates') ?? [] as $embeddedTemplate) {
                    if ($embeddedTemplate instanceof ModuleNode) {
                        $embeddedTemplates[$embeddedTemplate->getAttribute('index')] = $embeddedTemplate;
                    }
                }
            }

            $embeddedTemplate = $node instanceof EmbedNode ? $embeddedTemplates[$node->getAttribute('index')] ?? null : null;
            if (null !== $embeddedTemplate) {
                // the blocks it overrides are displayed here, with the variables of the template
                $collect($embeddedTemplate);
            }

            $include = self::getInclude($node, $embeddedTemplate);
            if (null !== $include) {
                [$includedTemplateName, $variables, $withContext] = $include;
                $includedReads = self::getTemplateReads($twig, $includedTemplateName);

                // a variable given by a key of `with` holds the objects of its value
                $keyed = [];
                foreach ($variables instanceof ArrayExpression ? $variables->getKeyValuePairs() : [] as ['key' => $key, 'value' => $value]) {
                    if ($key instanceof ConstantExpression) {
                        $keyed[(string) $key->getAttribute('value')] = true;
                        $addIncludedAttributes($getChains($value), $includedReads['attributes']);
                    }
                }

                if ($withContext) {
                    $read += array_fill_keys($includedReads['variables'], true);
                    $addAttributes([[]], $includedReads['attributes']);
                    // a variable of this template set to a chain, or looping over one, holds the objects of the chain
                    foreach ($includedReads['variables'] as $variableName) {
                        if (!isset($keyed[$variableName])) {
                            $addIncludedAttributes($chains[$variableName] ?? [], $includedReads['attributes']);
                        }
                    }
                }
            }

            foreach ($node as $child) {
                $collect($child);
            }
        };
        $collect($tree);

        // a parameter of a macro holds the objects of the arguments its calls give it: the chains the template reads
        // are also read from the objects of the chains of the arguments, until there are no new ones of at most
        // MAX_ATTRIBUTE_DEPTH attributes
        do {
            $count = \count($attributes);
            // `varargs[0].name` reads `name` of an argument
            $paths = [...array_values($attributes), ...array_values(array_filter(array_map(static fn (array $path): array => \array_slice($path, 1), $attributes)))];
            foreach ($macroArguments as $value) {
                $addIncludedAttributes($getChains($value), $paths);
            }
        } while (\count($attributes) !== $count);

        return self::$templateReads[$templateName] = [
            'variables' => array_map('strval', array_keys($read)),
            'attributes' => array_values($attributes),
        ];
    }

    /**
     * The variable whose objects $value holds, and the chain of attributes of it (see getAttributePath()) giving them:
     * none for the variable itself. Null if $value is something else. Twig >= 3.15 gives the value of a single `set`
     * as a list of it.
     *
     * @return array{NameExpression, list<string>}|null
     */
    private static function getObjectsPath(Node $value): ?array
    {
        if (!$value instanceof AbstractExpression && 1 === \count($value)) {
            $value = $value->getNode('0');
        }

        if ($value instanceof GetAttrExpression) {
            return self::getAttributePath($value);
        }

        return $value instanceof NameExpression && !$value instanceof AssignNameExpression ? [$value, []] : null;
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
}
