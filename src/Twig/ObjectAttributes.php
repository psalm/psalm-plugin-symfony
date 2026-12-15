<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Twig;

use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Context as PsalmContext;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\Analyzer\FunctionLikeAnalyzer;
use Psalm\Internal\Codebase\ReceiverPropertyTaints;
use Psalm\Internal\Codebase\TaintFlowGraph;
use Psalm\Internal\Codebase\TaintStore;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Internal\MethodIdentifier;
use Psalm\Internal\Provider\ClassLikeStorageProvider;
use Psalm\Internal\Type\TemplateInferredTypeReplacer;
use Psalm\Internal\Type\TemplateResult;
use Psalm\Internal\Type\TypeVariableTracker;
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
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNever;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TResource;
use Psalm\Type\Atomic\TTemplateParam;
use Psalm\Type\Atomic\TVoid;
use Psalm\Type\Union;
use Twig\Extension\CoreExtension;

/**
 * What Twig gives for the attributes of the objects of a class, and the types of it.
 */
final class ObjectAttributes
{
    /** what the nodes of the attributes of the objects whose class the analysis can't tell start with (see getAnyObjectAttribute()) */
    private const ANY_OBJECT = '*';

    /** the most methods, a method and its overrides, a method call or an attribute of an object is linked to (see getMethodCallTaintDestination() and getMethodReturns()) */
    public const MAX_CALLED_METHODS = 8;

    /** @var array<string, DataFlowNode|null> class and attribute => what Twig gives for the attribute of an object of the class (see getObjectAttribute()) */
    private static $objectAttributes = [];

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
     * The node of what Twig gives for the attribute $attribute (see TemplateReads::getAttributeStep()) of $object (see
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
    public static function getObjectAttribute(Codebase $codebase, TaintFlowGraph $graph, ?TNamedObject $object, string $attribute): ?DataFlowNode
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
        [$name, $isMethodCall, $isKey] = TemplateReads::parseAttribute($attribute);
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

        [$name, $isMethodCall, $isKey] = TemplateReads::parseAttribute($attribute);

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
            $nameNode = self::getAnyObjectAttributeName($attribute);
            $graph->addNode($nameNode);
            self::callWithAttributeName($codebase, $graph, $nameNode, $magicMethods, $node);
        }

        return self::$anyObjectAttributes[$attribute] = $node;
    }

    /**
     * The node of the name of the attribute $attribute of an object of any class, if it is only known when rendering.
     *
     * @psalm-pure
     */
    private static function getAnyObjectAttributeName(string $attribute): DataFlowNode
    {
        return DataFlowNode::getForPropertyFetch(self::ANY_OBJECT.'.'.$attribute.' name');
    }

    /**
     * Gives the magic methods Twig may call for the attribute $attribute, whose name is only known when rendering, of
     * $objects (see getObjects()) that name, $name, and $destination what they return of it.
     *
     * @param list<TNamedObject|null> $objects
     */
    public static function taintAttributeName(Codebase $codebase, TaintFlowGraph $graph, array $objects, string $attribute, DataFlowNode $name, DataFlowNode $destination): void
    {
        foreach ($objects as $object) {
            if (null === $object) {
                // the magic methods of any class, linked to a name of their own once
                self::getAnyObjectAttribute($codebase, $graph, $attribute);
                $graph->addPath($name, self::getAnyObjectAttributeName($attribute), 'arg');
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
            self::callWithAttributeName($codebase, $graph, $name, $methods, $destination);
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
     * The types of what Twig gives for the attribute $attribute (see TemplateReads::getAttributeStep()) of $object (see
     * getObjectAttribute()): the declared type of the public property, or else of the magic property and the declared
     * return types of the methods, the declared return types of the magic methods and the types the providers give, with
     * the type arguments of $object. Anything, if it isn't declared.
     *
     * @return list<Union>
     */
    public static function getAttributeTypes(Codebase $codebase, TaintFlowGraph $graph, TNamedObject $object, string $attribute): array
    {
        $storage = $codebase->classlike_storage_provider->get($object->value);
        [$name, $isMethodCall, $isKey] = TemplateReads::parseAttribute($attribute);

        $attributeTypes = [];
        $types = [];
        $property = null === $name || $isMethodCall || $isKey ? null : self::getPublicProperty($codebase, $storage, $name);
        if (null !== $property) {
            $types[] = $property->type;
        } elseif (null === $name && !$isKey) {
            // those of any of its public properties and methods
            foreach (self::getPublicAttributes($codebase, $storage) as $publicAttribute) {
                $attributeTypes = [...$attributeTypes, ...self::getAttributeTypes($codebase, $graph, $object, $publicAttribute)];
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
                $attributeTypes[] = $attributeType;
            }
        }

        return $attributeTypes;
    }

    /**
     * What the providers give for the attribute $attribute (see TemplateReads::getAttributeStep()) of an object of the class
     * of $storage, or of any class if it is null (see AttributeProviderInterface). An ArrayAccess gives for a key what
     * they give for the attribute of its name.
     *
     * @return list<array{DataFlowNode, Union|null}>
     */
    private static function getProvidedAttributes(Codebase $codebase, TaintFlowGraph $graph, ?ClassLikeStorage $storage, string $attribute): array
    {
        [$name, $isMethodCall, $isKey] = TemplateReads::parseAttribute($attribute);
        if ($isKey && null !== $storage && !self::isArrayAccess($storage)) {
            return [];
        }

        $sources = [];
        foreach (self::$attributeProviders as $provider => $_) {
            $sources = [...$sources, ...$provider::getAttributeSources($codebase, $graph, $storage, ($name ?? TemplateReads::ANY_ATTRIBUTE).($isMethodCall ? '()' : ''))];
        }

        return $sources;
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
     * The attributes Twig may give for an attribute of an object of the class of $storage whose name is only known
     * when rendering (see getObjectAttribute()): `name` for each public property and magic property, `name()` for
     * each public method (see TemplateReads::getAttributeStep()).
     *
     * @return list<string>
     */
    private static function getPublicAttributes(Codebase $codebase, ClassLikeStorage $storage): array
    {
        $attributes = [];
        foreach ($storage->declaring_property_ids as $name => $_) {
            if (null !== self::getPublicProperty($codebase, $storage, $name)) {
                $attributes[] = TemplateReads::escapeAttributeName($name);
            }
        }

        foreach ($storage->pseudo_property_get_types as $name => $_) {
            $attributes[] = TemplateReads::escapeAttributeName(ltrim($name, '$'));
        }

        foreach ($storage->declaring_method_ids as $methodName => $declaringMethodId) {
            if (ClassLikeAnalyzer::VISIBILITY_PUBLIC === $codebase->methods->getStorage($declaringMethodId)->visibility) {
                $attributes[] = $methodName.'()';
            }
        }

        return array_values(array_unique($attributes));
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
     * The magic methods Twig may call for the attribute $attribute (see TemplateReads::getAttributeStep()) of an object of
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
        [$name, $isMethodCall, $isKey] = TemplateReads::parseAttribute($attribute);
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
     * The nodes of what $method, the magic method $methodName of the class of $storage, gives for the attribute
     * $attribute, its first argument, by its `@psalm-flow` annotations, as Psalm does for a PHP call: what it reads of
     * the properties of its object (`$this->$name -> return`) and of keyed stores (`Store::$data[$name] -> return`).
     *
     * @return list<DataFlowNode>
     */
    private static function getMagicReads(Codebase $codebase, TaintFlowGraph $graph, ClassLikeStorage $storage, string $methodName, MethodStorage $method, string $attribute): array
    {
        [$name] = TemplateReads::parseAttribute($attribute);
        $label = $storage->name.'::'.$methodName.'('.($name ?? TemplateReads::ANY_ATTRIBUTE).')';
        $reads = [];
        foreach ($method->taint_property_reads as $read) {
            $property = DataFlowNode::getForPropertyFetch($label.' property');
            // a property whose name the analysis can't tell can be any of them
            $names = null !== $name && 0 === $read['name'] ? [$name] : [$name ?? TemplateReads::ANY_ATTRIBUTE, ...array_keys($storage->declaring_property_ids), ...array_map(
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
     * The objects of $types, the types of the attributes of $receiver if it is given, once each: null for an object
     * whose class the analysis can't tell. An object of an intersection is of each of its classes the analysis can tell.
     *
     * @param list<Union> $types
     *
     * @return list<TNamedObject|null>
     */
    public static function getObjects(Codebase $codebase, array $types, ?TNamedObject $receiver = null): array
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
     * The atomic types of $type, with those of the branches of its conditional types and, if $withBounds, of the bounds
     * of its template parameters instead of them, and the types the type variables of what Psalm infers stand for.
     *
     * @return non-empty-list<Type\Atomic>
     */
    public static function getAtomics(Codebase $codebase, Union $type, bool $withBounds = true): array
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
    public static function getItemTypes(Codebase $codebase, Union $type): array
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
    public static function mayBeObject(Type\Atomic $atomic): bool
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
     * $location, that of a call of $method, if Psalm specializes the calls of $method to their locations, as it does
     * its PHP calls (see TaintFlowGraph::isCallSpecialized()): those of a method annotated with
     * `@psalm-taint-specialize` or pure, and those of a method of the project that can't be overridden, as long as
     * it turns out to be pure. Else null. A method whose calls are specialized returns to each call only what that
     * call gives it, and what it returns of its own: its unspecialized return node must have no edge, which would
     * take what every call gives it, and stop it from returning to the calls.
     */
    public static function getCallSpecialization(Codebase $codebase, TaintFlowGraph $graph, FunctionLikeStorage $method, ?CodeLocation $location): ?CodeLocation
    {
        return null !== $location && TaintFlowGraph::isCallSpecialized($graph, $codebase, $method, $location) ? $location : null;
    }

    /**
     * The methods of every class, by lowercase name, with the method id their body uses.
     *
     * @return array<lowercase-string, non-empty-list<array{string, MethodStorage, string}>>
     */
    public static function getMethodsByName(Codebase $codebase): array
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
    public static function getDescendants(string $class): array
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
}
