<?php // A route collection holds routes by name

namespace RouteCollection;

use Symfony\Component\Routing\RouterInterface;

use function Psalm\Testing\assertType;

function test(RouterInterface $router): void
{
    foreach ($router->getRouteCollection() as $name => $route) {
        assertType('string', $name);
        assertType('\Symfony\Component\Routing\Route', $route);
    }

    foreach ($router->getRouteCollection()->all() as $name => $route) {
        assertType('string', $name);
        assertType('\Symfony\Component\Routing\Route', $route);
    }
}
