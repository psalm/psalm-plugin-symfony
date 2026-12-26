<?php // Assert RouteCollection::all() return types

namespace RouteCollection\AssertRouteCollectionAllReturnTypes;

use Symfony\Component\Routing\RouterInterface;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(RouterInterface $router): void
    {
        foreach ($router->getRouteCollection()->all() as $routeName => $route) {
            echo $routeName;
            assertType('string', $routeName);
            assertType('\Symfony\Component\Routing\Route', $route);
        }
    }
}
