<?php // Psalm recognizes return type of service got via 'ContainerInterface::get() using service ID'

namespace ContainerXml\RecognizesReturnTypeServiceGotVia;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): bool
    {
        return $container->get('service_container')->has('lorem');
    }
}
