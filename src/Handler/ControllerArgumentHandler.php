<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Handler;

use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\DataFlow\DataFlowNode;
use Psalm\Plugin\EventHandler\AfterClassLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\Storage\AttributeStorage;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Storage\MethodStorage;
use Psalm\SymfonyPsalmPlugin\Symfony\ContainerMeta;
use Psalm\SymfonyPsalmPlugin\Symfony\FrameworkCalls;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TMixed;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TString;
use Psalm\Type\Union;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;

/**
 * Taints the arguments Symfony gives a controller from the request: the parameters of the path of its `#[Route]`, and
 * those of the `#[MapQueryParameter]`, `#[MapRequestHeader]`, `#[MapQueryString]` and `#[MapRequestPayload]`
 * attributes.
 */
final class ControllerArgumentHandler implements AfterClassLikeAnalysisInterface
{
    private const MAP_QUERY_PARAMETER = 'Symfony\Component\HttpKernel\Attribute\MapQueryParameter';

    private const MAP_REQUEST_HEADER = 'Symfony\Component\HttpKernel\Attribute\MapRequestHeader';

    private const IGNORE_ATTRIBUTES = [
        'Symfony\Component\Serializer\Attribute\Ignore',
        // removed in Symfony 8.0
        'Symfony\Component\Serializer\Annotation\Ignore',
    ];

    /**
     * The positions of the arguments of the attributes read here.
     */
    private const ROUTE_PATH_ARGUMENT = 0;
    private const ROUTE_REQUIREMENTS_ARGUMENT = 2;
    private const QUERY_PARAMETER_FILTER_ARGUMENT = 1;
    private const QUERY_PARAMETER_OPTIONS_ARGUMENT = 3;
    private const PAYLOAD_TYPE_ARGUMENT = 5;

    /**
     * A parameter of a route path, e.g. `{!slug:post.slug<[a-z-]+>?default}`: the
     * argument `$post` gets it, and the requirement is that of `slug`.
     *
     * @see \Symfony\Component\Routing\Route::extractInlineDefaultsAndRequirements()
     */
    private const PATH_PARAMETER = '/\{!?([\w\x80-\xFF]++)(?::([\w\x80-\xFF]++)(?:\.[\w\x80-\xFF]++)?)?(?:<(.*?)>)?(?:\?[^}]*+)?\}/';

    /**
     * What a path parameter without a requirement matches, at most.
     *
     * @see \Symfony\Component\Routing\RouteCompiler::compilePattern()
     */
    private const DEFAULT_REQUIREMENT = '[^/]+';

    private static ?ContainerMeta $containerMeta = null;

    public static function init(?ContainerMeta $containerMeta): void
    {
        self::$containerMeta = $containerMeta;
    }

    #[\Override]
    public static function afterStatementAnalysis(AfterClassLikeAnalysisEvent $event): ?bool
    {
        $codebase = $event->getCodebase();
        $statementsSource = $event->getStatementsSource();
        if (!$codebase->tracksTaintFlow($statementsSource)) {
            return null;
        }

        $storage = $event->getClasslikeStorage();
        $classRoutes = self::getRoutes($codebase, $storage->attributes);
        $hasMethodRoute = false;
        $methods = [];
        // the routes of the class are also those of the methods it inherits
        foreach ($storage->declaring_method_ids as $methodName => $declaringMethodId) {
            $methods[$methodName] = $codebase->methods->getStorage($declaringMethodId);
            $hasMethodRoute = $hasMethodRoute || [] !== self::getRoutes($codebase, $methods[$methodName]->attributes);
        }

        foreach ($methods as $methodName => $method) {
            if (ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $method->visibility) {
                continue;
            }

            $routes = [];
            foreach (self::getRoutes($codebase, $method->attributes) as $route) {
                // the first route of the class is the prefix of those of its methods
                $routes[] = [...array_slice($classRoutes, 0, 1), $route];
            }
            if (!$hasMethodRoute && '__invoke' === $methodName) {
                $routes = array_map(static fn (AttributeStorage $route): array => [$route], $classRoutes);
            }

            self::taintArguments($codebase, $statementsSource, (string) $storage->declaring_method_ids[$methodName], $method, self::getPathParameters($codebase, $routes));
        }

        return null;
    }

    /**
     * @param array<string, int> $pathParameters the taints the requirements remove of the path parameter each argument gets
     */
    private static function taintArguments(Codebase $codebase, StatementsSource $statementsSource, string $methodId, MethodStorage $method, array $pathParameters): void
    {
        foreach ($method->params as $offset => $param) {
            $removedTaints = $pathParameters[$param->name] ?? null;
            $payloadClasses = [];
            foreach ($param->attributes as $attribute) {
                if (self::MAP_QUERY_PARAMETER === $attribute->fq_class_name) {
                    // without the query parameter, an optional argument takes the path parameter of its name
                    $isOptional = $param->is_optional || $param->is_nullable || true === $param->type?->isNullable();
                    $removedTaints = ($isOptional ? $removedTaints ?? -1 : -1) & self::getTaintsRemovedByRegexp($codebase, $attribute, $param->type);
                } elseif (self::MAP_REQUEST_HEADER === $attribute->fq_class_name) {
                    $removedTaints = 0;
                } elseif (self::isOfClass($codebase, $attribute, FrameworkCallsHandler::PAYLOAD_ATTRIBUTES)) {
                    $payloadClasses = null === $param->type ? [] : FrameworkCalls::getObjectClasses($param->type);
                    $itemType = self::getArgument($codebase, $attribute, 'type', self::PAYLOAD_TYPE_ARGUMENT);
                    if (self::isOfClass($codebase, $attribute, [FrameworkCallsHandler::MAP_REQUEST_PAYLOAD]) && true === $itemType?->isSingleStringLiteral()) {
                        $itemClass = preg_replace('/(\[\])+$/', '', $itemType->getSingleStringLiteral()->value);
                        if ('string' === $itemClass) {
                            $removedTaints = 0;
                        } else {
                            $payloadClasses[] = (string) $itemClass;
                        }
                    }
                }
            }

            if (null !== $removedTaints && !self::canHoldInput($codebase, $param->type)) {
                $removedTaints = null;
            }
            if (null === $removedTaints && [] === $payloadClasses) {
                continue;
            }

            $source = self::getSource($codebase, 'argument $'.$param->name.' of '.$methodId, $param->location ?? $method->location);
            if (null === $source) {
                continue;
            }

            foreach ($payloadClasses as $payloadClass) {
                self::taintPayload($codebase, $statementsSource, $source, $payloadClass);
                if (self::isTrackedByObject($codebase, $payloadClass)) {
                    $removedTaints = 0;
                }
            }

            if (null !== $removedTaints) {
                self::taintParameter($codebase, $statementsSource, $source, $methodId, $offset, $removedTaints);
            }
        }
    }

    /**
     * Taints what the serializer gives an object of $class it makes from the request: the arguments of its
     * constructor, its setters and its adders, its public properties, and those of the objects they hold.
     *
     * @param array<lowercase-string, true> $visited
     */
    private static function taintPayload(Codebase $codebase, StatementsSource $statementsSource, DataFlowNode $source, string $class, array &$visited = []): void
    {
        $classId = strtolower($class);
        if (isset($visited[$classId]) || !$codebase->classlike_storage_provider->has($class)) {
            return;
        }
        $visited[$classId] = true;

        $storage = $codebase->classlike_storage_provider->get($class);
        // a value object of a library, such as a date or a UUID, checks what it is made from
        if (!self::isInProject($codebase, $storage)) {
            return;
        }

        $types = [];
        // what the serializer doesn't set: the ignored attributes, and then what it gave the constructor or a setter
        $skipped = self::getIgnoredAttributes($codebase, $storage);
        $constructorId = $storage->declaring_method_ids['__construct'] ?? null;
        $constructor = null === $constructorId ? null : $codebase->methods->getStorage($constructorId);
        if (null !== $constructor && ClassLikeAnalyzer::VISIBILITY_PUBLIC === $constructor->visibility) {
            foreach ($constructor->params as $offset => $param) {
                if (isset($skipped[strtolower($param->name)])) {
                    continue;
                }
                $skipped[strtolower($param->name)] = true;
                $types[] = $param->type;
                if (self::canHoldInput($codebase, $param->type)) {
                    self::taintParameter($codebase, $statementsSource, $source, (string) $constructorId, $offset);
                }
            }
        }

        foreach ($storage->declaring_method_ids as $methodName => $declaringMethodId) {
            $attribute = substr($methodName, 3);
            $isSetter = str_starts_with($methodName, 'set');
            // the items of a collection are given to its adder one by one, if it has a remover
            if (!$isSetter && !(str_starts_with($methodName, 'add') && isset($storage->declaring_method_ids['remove'.$attribute]))) {
                continue;
            }

            $method = $codebase->methods->getStorage($declaringMethodId);
            $param = $method->params[0] ?? null;
            if (false === ($method->params[1]->is_optional ?? true)) {
                continue;
            }
            if (null === $param || isset($skipped[$attribute]) || ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $method->visibility || $method->is_static) {
                continue;
            }

            if ($isSetter) {
                $skipped[$attribute] = true;
            }
            $types[] = $param->type;
            if (self::canHoldInput($codebase, $param->type)) {
                self::taintParameter($codebase, $statementsSource, $source, (string) $declaringMethodId, 0);
            }
        }

        foreach ($storage->declaring_property_ids as $name => $declaringClass) {
            $property = $codebase->classlike_storage_provider->get($declaringClass)->properties[$name] ?? null;
            if (null === $property || isset($skipped[strtolower($name)]) || ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $property->visibility || $property->is_static || $property->readonly) {
                continue;
            }

            $types[] = $property->type;
            if (self::canHoldInput($codebase, $property->type)) {
                $codebase->addTaintPropertyAssignment($statementsSource, $source, $declaringClass.'::$'.$name);
            }
        }

        foreach ($types as $type) {
            foreach (null === $type ? [] : FrameworkCalls::getObjectClasses($type) as $nestedClass) {
                self::taintPayload($codebase, $statementsSource, $source, $nestedClass, $visited);
            }
        }
    }

    /**
     * The lowercase names of the attributes of $storage that `#[Ignore]` on their property or accessor excludes.
     *
     * @return array<string, true>
     */
    private static function getIgnoredAttributes(Codebase $codebase, ClassLikeStorage $storage): array
    {
        $ignored = [];
        foreach ($storage->declaring_property_ids as $name => $declaringClass) {
            if (self::isIgnored($codebase->classlike_storage_provider->get($declaringClass)->properties[$name]->attributes ?? [])) {
                $ignored[strtolower($name)] = true;
            }
        }
        foreach ($storage->declaring_method_ids as $methodName => $declaringMethodId) {
            if (self::isIgnored($codebase->methods->getStorage($declaringMethodId)->attributes)) {
                $ignored[(string) preg_replace('/^(?:get|set|is|has|can)/', '', $methodName)] = true;
            }
        }

        return $ignored;
    }

    /**
     * @param array<array-key, AttributeStorage> $attributes
     */
    private static function isIgnored(array $attributes): bool
    {
        foreach ($attributes as $attribute) {
            if (in_array($attribute->fq_class_name, self::IGNORE_ATTRIBUTES, true)) {
                return true;
            }
        }

        return false;
    }

    private static function taintParameter(Codebase $codebase, StatementsSource $statementsSource, DataFlowNode $source, string $methodId, int $offset, int $removedTaints = 0): void
    {
        $argument = $codebase->getTaintArgumentNode($statementsSource, $methodId, $offset);
        if (null !== $argument) {
            $codebase->addTaintPath($statementsSource, $source, $argument, '=', 0, $removedTaints);
        }
    }

    private static function getSource(Codebase $codebase, string $label, ?CodeLocation $location): ?DataFlowNode
    {
        if (null === $location) {
            return null;
        }

        $nodes = $codebase->addTaintSource(new Union([new TString()]), $label, $location)->parent_nodes;

        return [] === $nodes ? null : reset($nodes);
    }

    /**
     * Whether a value of $type can be what the client sent, rather than an object made or found from it, whose
     * properties are tainted apart unless Psalm tracks the taints of each object.
     */
    private static function canHoldInput(Codebase $codebase, ?Union $type): bool
    {
        foreach ($type?->getAtomicTypes() ?? [] as $atomic) {
            if ($atomic instanceof TNamedObject ? self::isTrackedByObject($codebase, $atomic->value) : !$atomic instanceof TNull) {
                return true;
            }
        }

        return null === $type;
    }

    /**
     * Whether the taints of an object of $class, such as an immutable one, are those of the value holding it: its
     * properties don't take what the class is given elsewhere.
     */
    private static function isTrackedByObject(Codebase $codebase, string $class): bool
    {
        if (!$codebase->classlike_storage_provider->has($class)) {
            return false;
        }

        $storage = $codebase->classlike_storage_provider->get($class);

        return $storage->specialize_instance && self::isInProject($codebase, $storage);
    }

    private static function isInProject(Codebase $codebase, ClassLikeStorage $storage): bool
    {
        return !$storage->is_enum && null !== $storage->location && $codebase->config->isInProjectDirs($storage->location->file_path);
    }

    /**
     * Whether $attribute is one of $classes, or extends it, as Symfony also reads those.
     *
     * @param list<string> $classes
     */
    private static function isOfClass(Codebase $codebase, AttributeStorage $attribute, array $classes): bool
    {
        $name = $attribute->fq_class_name;
        if (in_array($name, $classes, true)) {
            return true;
        }

        $parents = $codebase->classlike_storage_provider->has($name) ? $codebase->classlike_storage_provider->get($name)->parent_classes : [];

        return [] !== array_intersect($classes, $parents);
    }

    /**
     * @param array<array-key, AttributeStorage> $attributes
     *
     * @return list<AttributeStorage>
     */
    private static function getRoutes(Codebase $codebase, array $attributes): array
    {
        return array_values(array_filter(
            $attributes,
            static fn (AttributeStorage $attribute): bool => self::isOfClass($codebase, $attribute, FrameworkCallsHandler::ROUTE_ATTRIBUTES),
        ));
    }

    /**
     * The names of the arguments that get a parameter of the paths of $routes, with the taints that the requirements of
     * all these parameters remove.
     *
     * @param list<list<AttributeStorage>> $routes the attributes each route is made of, the prefix first
     *
     * @return array<string, int>
     */
    private static function getPathParameters(Codebase $codebase, array $routes): array
    {
        $parameters = [];
        foreach ($routes as $attributes) {
            $requirements = [];
            foreach ($attributes as $attribute) {
                $requirements = [...$requirements, ...self::getStrings(self::getArgument($codebase, $attribute, 'requirements', self::ROUTE_REQUIREMENTS_ARGUMENT))];
            }

            foreach ($attributes as $attribute) {
                // a localized route has a path for each locale
                foreach (self::getStrings(self::getArgument($codebase, $attribute, 'path', self::ROUTE_PATH_ARGUMENT)) as $path) {
                    preg_match_all(self::PATH_PARAMETER, (string) $path, $matches, \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);
                    foreach ($matches as $match) {
                        $name = (string) $match[1];
                        $requirement = array_key_exists($name, $requirements) ? $requirements[$name] : ($match[3] ?? self::DEFAULT_REQUIREMENT);
                        $removedTaints = null === $requirement ? 0 : self::getTaintsRemovedByRequirement($codebase, $requirement);
                        $argument = $match[2] ?? $name;
                        $parameters[$argument] = ($parameters[$argument] ?? -1) & $removedTaints;
                    }
                }
            }
        }

        return $parameters;
    }

    private static function getTaintsRemovedByRequirement(Codebase $codebase, string $requirement): int
    {
        $requirement = self::resolveContainerParameters($requirement);
        if (null === $requirement) {
            // such a parameter is there to restrict the values, mostly to the locales of the project
            return -1;
        }

        // Symfony anchors the requirement itself
        $requirement = (string) preg_replace('/^(?:\^|\\\\A)|(?:\$|\\\\z)$/D', '', $requirement);

        return $codebase->getTaintsRemovedByPattern('{^(?:'.$requirement.')$}sD');
    }

    /**
     * @return ?string null if a container parameter is not known
     *
     * @see \Symfony\Bundle\FrameworkBundle\Routing\Router::resolve()
     */
    private static function resolveContainerParameters(string $requirement): ?string
    {
        $resolved = '';
        foreach (preg_split('/(%%|%[^%\s]++%)/', $requirement, -1, \PREG_SPLIT_DELIM_CAPTURE) ?: [] as $i => $part) {
            if (0 === $i % 2) {
                $resolved .= $part;
                continue;
            }
            if ('%%' === $part) {
                $resolved .= '%';
                continue;
            }

            try {
                $value = self::$containerMeta?->getParameter(substr($part, 1, -1));
            } catch (ParameterNotFoundException) {
                return null;
            }
            if ((!is_string($value) && !is_int($value)) || str_contains((string) $value, '%env(')) {
                return null;
            }
            $resolved .= (string) $value;
        }

        return $resolved;
    }

    /**
     * Symfony checks the regexp of an argument that is a string, unless the attribute gives another filter.
     */
    private static function getTaintsRemovedByRegexp(Codebase $codebase, AttributeStorage $attribute, ?Union $type): int
    {
        foreach ($type?->getAtomicTypes() ?? [new TMixed()] as $atomic) {
            if (!$atomic instanceof TString && !$atomic instanceof TNull) {
                return 0;
            }
        }

        $filter = self::getArgument($codebase, $attribute, 'filter', self::QUERY_PARAMETER_FILTER_ARGUMENT);
        if (null !== $filter && !$filter->isNull() && !($filter->isSingleIntLiteral() && \FILTER_VALIDATE_REGEXP === $filter->getSingleIntLiteral()->value)) {
            return 0;
        }

        $options = self::getStrings(self::getArgument($codebase, $attribute, 'options', self::QUERY_PARAMETER_OPTIONS_ARGUMENT));

        return isset($options['regexp']) ? $codebase->getTaintsRemovedByPattern($options['regexp']) : 0;
    }

    private static function getArgument(Codebase $codebase, AttributeStorage $attribute, string $name, int $position): ?Union
    {
        foreach ($attribute->args as $i => $arg) {
            if (null === $arg->name ? $position === $i : $name === $arg->name) {
                return $codebase->getAttributeArgType($arg);
            }
        }

        return null;
    }

    /**
     * The literal string $type is, or those of the array it is by key, null for the others.
     *
     * @return array<array-key, ?string>
     */
    private static function getStrings(?Union $type): array
    {
        if (null === $type || !$type->isSingle()) {
            return [];
        }

        $atomic = $type->getSingleAtomic();
        if (!$atomic instanceof TKeyedArray) {
            return $type->isSingleStringLiteral() ? [$type->getSingleStringLiteral()->value] : [];
        }

        return array_map(
            static fn (Union $value): ?string => $value->isSingleStringLiteral() ? $value->getSingleStringLiteral()->value : null,
            $atomic->properties,
        );
    }
}
