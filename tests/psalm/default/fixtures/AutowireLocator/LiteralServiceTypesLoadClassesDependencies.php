<?php // Literal service types load classes from dependencies

namespace AutowireLocator\LiteralServiceTypesLoadClassesDependencies;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

final class Consumer {
    public function __construct(
        #[AutowireLocator(['logger' => 'Psr\Log\NullLogger'])]
        private ContainerInterface $services,
    ) {}

    public function run(): void { $this->services->get('logger')->info('hello'); }
}
