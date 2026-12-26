<?php // Without the XML file of the container, the class name given to get() is the class of the service

namespace ContainerService;

use Symfony\Component\DependencyInjection\ContainerInterface;

use function Psalm\Testing\assertType;

final class Service {}

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        assertType('Service', $container->get(Service::class));
        $container->get(Service::class)->unknown(); // error: UndefinedMethod "Method ContainerService\Service::unknown does not exist"

        // self, static and parent are not resolved
        assertType('object', $container->get(self::class));
    }
}
