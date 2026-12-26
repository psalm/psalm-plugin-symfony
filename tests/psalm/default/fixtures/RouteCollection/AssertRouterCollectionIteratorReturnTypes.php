<?php // Assert router collection iterator return types

namespace RouteCollection\AssertRouterCollectionIteratorReturnTypes;

use Symfony\Component\Routing\RouterInterface;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(RouterInterface $router): void
    {
        $routeCollection = $router->getRouteCollection();
        foreach ($routeCollection as $routeName => $route) {
            echo $routeName;
            assertType('string', $routeName);
            assertType('\Symfony\Component\Routing\Route', $route);
        }
    }
}
