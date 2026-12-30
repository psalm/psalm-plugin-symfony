<?php

declare(strict_types=1);

namespace Psalm\SymfonyPsalmPlugin\Handler;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\IssueBuffer;
use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\SymfonyPsalmPlugin\Issue\MissingRouteParameter;
use Psalm\SymfonyPsalmPlugin\Issue\RouteNotFound;
use Psalm\SymfonyPsalmPlugin\Symfony\ContainerMeta;
use Psalm\SymfonyPsalmPlugin\Symfony\FrameworkCalls;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Union;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 * Marks the controllers of the routes that the router dumped in its cache as used, and checks the calls generating the
 * URL of a route against them.
 */
final class RouterHandler implements AfterClassLikeVisitInterface, AfterCodebasePopulatedInterface, AfterMethodCallAnalysisInterface
{
    private const ROUTES_CACHE_FILE = 'url_generating_routes.php';

    /**
     * The methods generating the URL of a route, with the name of their first parameter, the route.
     */
    private const URL_GENERATING_METHODS = [
        'Symfony\Component\Routing\Generator\UrlGeneratorInterface::generate' => 'name',
        'Symfony\Bundle\FrameworkBundle\Controller\AbstractController::generateurl' => 'route',
        'Symfony\Bundle\FrameworkBundle\Controller\AbstractController::redirecttoroute' => 'route',
    ];

    /**
     * The names of the parameters that a class sets in the request context, which `UrlGenerator` falls back to.
     */
    private const CONTEXT_PARAMETERS_METADATA = 'symfony_request_context_parameters';

    private const UNKNOWN_CONTEXT_PARAMETER = '*';

    private static ?ContainerMeta $containerMeta = null;

    private static string $routesFileName = '';

    /**
     * @var array<array-key, list<string>>|null the mandatory parameters by the name of the route
     */
    private static ?array $mandatoryParameters = null;

    /**
     * @var array<string, true>
     */
    private static array $contextParameters = [];

    public static function init(ContainerMeta $containerMeta): void
    {
        self::$containerMeta = $containerMeta;
    }

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event): void
    {
        if (!$event->getCodebase()->config->isInProjectDirs($event->getStatementsSource()->getFilePath())) {
            return;
        }

        $usesContext = false;
        $parameters = [];
        $nodes = (new NodeFinder())->find([$event->getStmt()], static fn (Node $node): bool => $node instanceof Name
            || ($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall) && $node->name instanceof Identifier);
        foreach ($nodes as $node) {
            if ($node instanceof Name) {
                $usesContext = $usesContext || 'Symfony\Component\Routing\RequestContext' === $node->getAttribute('resolvedName');
            } elseif (($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall) && $node->name instanceof Identifier) {
                switch ($node->name->toLowerString()) {
                    case 'getcontext':
                        $usesContext = true;
                        break;
                    case 'setparameter':
                        $name = $node->args[0] ?? null;
                        $parameters[] = $name instanceof Arg && null === $name->name && $name->value instanceof String_ ? $name->value->value : self::UNKNOWN_CONTEXT_PARAMETER;
                        break;
                    case 'setparameters':
                    case 'runwith':
                        $parameters[] = self::UNKNOWN_CONTEXT_PARAMETER;
                        break;
                }
            }
        }

        if ($usesContext && [] !== $parameters) {
            $event->getStorage()->custom_metadata[self::CONTEXT_PARAMETERS_METADATA] = $parameters;
        }
    }

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        self::$mandatoryParameters = null;

        $routesCacheFile = null === self::$containerMeta
            ? rtrim($event->getCodebase()->config->base_dir, DIRECTORY_SEPARATOR).'/'.self::getRoutesCacheFile(null)
            : self::getRoutesCacheFile(self::$containerMeta->getContainerXmlPath());
        if (!is_file($routesCacheFile) || !is_readable($routesCacheFile)) {
            return;
        }

        $routes = include $routesCacheFile;
        if (!is_array($routes)) {
            return;
        }

        self::loadMandatoryParameters($routes);
        self::loadContextParameters($event->getCodebase());
        self::$routesFileName = $event->getCodebase()->config->shortenFileName($routesCacheFile);

        foreach ($routes as $route) {
            // @see \Symfony\Component\Routing\Generator\Dumper\CompiledUrlGeneratorDumper::getCompiledRoutes()
            if (!is_array($route) || !is_array($route[1] ?? null)) {
                continue;
            }

            $controller = self::parseController($route[1]['_controller'] ?? null);
            if (null !== $controller) {
                // the controller resolver instantiates the controllers that are not services
                FrameworkCalls::callMethod($event->getCodebase(), $controller[0], '__construct', FrameworkCalls::KERNEL);
                FrameworkCalls::callMethod($event->getCodebase(), $controller[0], $controller[1], FrameworkCalls::KERNEL);
            }
        }
    }

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $nameParameter = self::URL_GENERATING_METHODS[$event->getDeclaringMethodId()] ?? null;
        if (null === $nameParameter || null === self::$mandatoryParameters) {
            return;
        }

        $nameArg = $parametersArg = null;
        foreach ($event->getExpr()->getArgs() as $position => $arg) {
            if ($arg->unpack) {
                return;
            }

            if (null === $arg->name ? 0 === $position : $nameParameter === $arg->name->name) {
                $nameArg = $arg->value;
            } elseif (null === $arg->name ? 1 === $position : 'parameters' === $arg->name->name) {
                $parametersArg = $arg->value;
            }
        }
        if (null === $nameArg) {
            return;
        }

        $source = $event->getStatementsSource();
        $nameType = $source->getNodeTypeProvider()->getType($nameArg);
        if (null === $nameType || !$nameType->isSingleStringLiteral()) {
            return;
        }

        $name = $nameType->getSingleStringLiteral()->value;
        $mandatoryParameters = self::$mandatoryParameters[$name] ?? null;
        if (null === $mandatoryParameters) {
            IssueBuffer::maybeAdd(new RouteNotFound($name, self::$routesFileName, new CodeLocation($source, $nameArg)), $source->getSuppressedIssues());

            return;
        }

        if ([] === $mandatoryParameters || isset(self::$contextParameters[self::UNKNOWN_CONTEXT_PARAMETER])) {
            return;
        }

        $parameters = null === $parametersArg ? [] : self::getKeys($source->getNodeTypeProvider()->getType($parametersArg));
        if (null === $parameters) {
            return;
        }

        $missingParameters = array_diff($mandatoryParameters, $parameters, array_keys(self::$contextParameters));
        if ([] !== $missingParameters) {
            IssueBuffer::maybeAdd(
                new MissingRouteParameter($name, $missingParameters, self::$routesFileName, new CodeLocation($source, $parametersArg ?? $nameArg)),
                $source->getSuppressedIssues(),
            );
        }
    }

    /**
     * The routes are dumped next to the container. Without one, the path is relative to the project.
     *
     * @psalm-pure
     */
    public static function getRoutesCacheFile(?string $containerXmlPath): string
    {
        return (null === $containerXmlPath ? 'var/cache/dev' : dirname($containerXmlPath)).'/'.self::ROUTES_CACHE_FILE;
    }

    /**
     * @see \Symfony\Component\Routing\Generator\CompiledUrlGenerator::generate()
     */
    private static function loadMandatoryParameters(array $routes): void
    {
        self::$mandatoryParameters = [];

        foreach ($routes as $name => $route) {
            $variables = is_array($route) && is_array($route[0] ?? null) ? array_filter($route[0], is_string(...)) : [];
            $defaults = is_array($route) && is_array($route[1] ?? null) ? $route[1] : [];
            // the locale can come from the request context
            $mandatory = array_values(array_diff($variables, array_keys($defaults), ['_locale']));

            $names = [$name];
            $canonicalName = $defaults['_canonical_route'] ?? null;
            if (is_string($canonicalName) && str_starts_with((string) $name, $canonicalName.'.')) {
                $names[] = $canonicalName;
            }

            foreach ($names as $generatedName) {
                // the locale that picks the localized route is not known: keep what all of them need
                self::$mandatoryParameters[$generatedName] = isset(self::$mandatoryParameters[$generatedName])
                    ? array_values(array_intersect(self::$mandatoryParameters[$generatedName], $mandatory))
                    : $mandatory;
            }
        }
    }

    private static function loadContextParameters(Codebase $codebase): void
    {
        self::$contextParameters = [];

        foreach ($codebase->classlike_storage_provider->getAll() as $storage) {
            /** @var list<string> $parameters */
            $parameters = $storage->custom_metadata[self::CONTEXT_PARAMETERS_METADATA] ?? [];
            self::$contextParameters += array_fill_keys($parameters, true);
        }
    }

    /**
     * @return list<array-key>|null null if the array can have other keys
     *
     * @psalm-mutation-free
     */
    private static function getKeys(?Union $type): ?array
    {
        $keys = [];
        foreach ($type?->getAtomicTypes() ?? [null] as $atomic) {
            if ($atomic instanceof TKeyedArray && null === $atomic->fallback_params) {
                array_push($keys, ...array_keys($atomic->properties));
            } elseif (!$atomic instanceof TArray || !$atomic->isEmptyArray()) {
                return null;
            }
        }

        return $keys;
    }

    /**
     * @see \Symfony\Component\HttpKernel\Controller\ContainerControllerResolver
     *
     * @return array{string, string}|null
     */
    private static function parseController(mixed $controller): ?array
    {
        if (is_array($controller) && is_string($controller[0] ?? null) && is_string($controller[1] ?? null)) {
            [$class, $method] = $controller;
        } elseif (is_string($controller) && '' !== $controller) {
            $parts = explode('::', $controller, 2);
            [$class, $method] = [$parts[0], $parts[1] ?? '__invoke'];
        } else {
            return null;
        }

        if (null !== self::$containerMeta) {
            try {
                $class = self::$containerMeta->get($class)->getClass() ?? $class;
            } catch (ServiceNotFoundException) {
            }
        }

        return [$class, $method];
    }
}
