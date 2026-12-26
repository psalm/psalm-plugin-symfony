<?php // Asserting container dependency raises issue

namespace ContainerDependency\ContainerDependencyRaisesIssue;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class SomeService
{
    // error: ContainerDependency "Container must not inject into services as dependency!"
    public function __construct(ContainerInterface $container)
    {
    }
}
