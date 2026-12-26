<?php // Invalid service types do not crash analysis

namespace AutowireLocator\InvalidServiceTypesNotCrashAnalysis;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

final class Consumer {
    public function __construct(
        #[AutowireLocator(['invalid' => 'Invalid<'])]
        private ContainerInterface $services,
    ) {}

    public function run(): mixed { return $this->services->get('invalid'); }
}
