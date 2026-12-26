<?php // The ids of services and the names of parameters have to be in snake_case

namespace NamingConventions;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\HttpKernelInterface;

function services(ContainerInterface $container): void
{
    // error: NamingConventionViolation "Use snake_case for configuration parameter and service names"
    $container->get('wronglyNamedService');
    $container->get('service_container');
    $container->get(HttpKernelInterface::class);
}

function parameters(ContainerInterface $container): void
{
    // error: NamingConventionViolation "Use snake_case for configuration parameter and service names"
    $container->getParameter('wronglyNamedParameter');
    $container->getParameter('kernel.environment');
    $container->getParameter('env(SOME_ENV_VAR)');
}
