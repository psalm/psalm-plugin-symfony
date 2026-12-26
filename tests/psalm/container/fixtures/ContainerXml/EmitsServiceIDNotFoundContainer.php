<?php // Psalm emits when service ID not found in container'

namespace ContainerXml\EmitsServiceIDNotFoundContainer;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        // error: ServiceNotFound "Service "not_a_service" not found"
        // error: MixedMethodCall "Cannot determine the methods of the object on the left hand side of this expression (object)"
        $container->get('not_a_service')->has('lorem');
    }
}
