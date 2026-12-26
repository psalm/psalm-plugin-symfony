<?php // There is no service naming convention violation, so no complaint.

namespace NamingConventions\ThereNoServiceNamingConventionViolationSoNo;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class App
{
    public function __invoke(ContainerInterface $container): bool
    {
        return $container->get('service_container')->has('lorem');
    }
}
