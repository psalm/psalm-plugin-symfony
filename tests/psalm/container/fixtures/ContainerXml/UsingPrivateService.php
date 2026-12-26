<?php // Using private service

namespace ContainerXml\UsingPrivateService;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        // error: PrivateService "Private service "private_service" used in container::get()"
        $container->get('private_service');
    }
}
