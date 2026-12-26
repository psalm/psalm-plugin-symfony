<?php // Detects parameter naming convention violation

namespace NamingConventions\DetectsParameterNamingConventionViolation;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        // error: NamingConventionViolation "Use snake_case for configuration parameter and service names"
        $container->getParameter('wronglyNamedParameter');
    }
}
