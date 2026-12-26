<?php // No service naming convention violation when using FQCNs

namespace NamingConventions\NoServiceNamingConventionViolationUsingFQCNs;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        $container->get(HttpKernelInterface::class);
    }
}
