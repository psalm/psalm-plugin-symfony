<?php // No parameter naming convention violation when using environment variables

namespace NamingConventions\NoParameterNamingConventionViolationUsing;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        $container->getParameter('env(SOME_ENV_VAR)');
    }
}
