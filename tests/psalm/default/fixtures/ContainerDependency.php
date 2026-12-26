<?php // A service that takes the whole container as a dependency is reported

namespace ContainerDependency;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class Reported
{
    // error: ContainerDependency "Container must not inject into services as dependency!"
    public function __construct(ContainerInterface $container)
    {
    }
}

final class Suppressed
{
    /** @psalm-suppress ContainerDependency */
    public function __construct(ContainerInterface $container)
    {
    }
}
