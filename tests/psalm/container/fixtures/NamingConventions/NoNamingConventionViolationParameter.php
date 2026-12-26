<?php // No naming convention violation for parameter

namespace NamingConventions\NoNamingConventionViolationParameter;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        $container->getParameter('kernel.cache_dir');
    }
}
