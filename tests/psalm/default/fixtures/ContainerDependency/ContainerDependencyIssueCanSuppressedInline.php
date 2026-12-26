<?php // Asserting container dependency issue can be suppressed inline

namespace ContainerDependency\ContainerDependencyIssueCanSuppressedInline;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class SomeService
{
    /** @psalm-suppress ContainerDependency */
    public function __construct(ContainerInterface $container)
    {
    }
}
