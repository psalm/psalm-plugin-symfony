<?php // the methods that the container calls on its services are marked as used

namespace ContainerDeadCode\MethodsContainerCallsServicesMarkedUsed\App\Service;

final class Setters
{
    public function __construct() {}
    public function setLogger(): void {}
    // error: PossiblyUnusedMethod "Cannot find any calls to method ContainerDeadCode\MethodsContainerCallsServicesMarkedUsed\App\Service\Setters::unused"
    public function unused(): void {}
}

final class Configurator
{
    // error: UnusedParam "Param #1 is never referenced in this method"
    public function configure(Setters $service): void {}
}

final class Product
{
    public function __construct() {}
}

final class ProductFactory
{
    public static function create(): Product { return new Product(); }
    public function build(): Product { return new Product(); }
}

final class Resettable
{
    public function reset(): void {}
}

// error: UnusedClass "Class ContainerDeadCode\MethodsContainerCallsServicesMarkedUsed\App\Service\Template is never used"
final class Template
{
    public function __construct() {}
}

namespace ContainerDeadCode\MethodsContainerCallsServicesMarkedUsed\App;

final class Kernel
{
    // error: PossiblyUnusedMethod "Cannot find any calls to method ContainerDeadCode\MethodsContainerCallsServicesMarkedUsed\App\Kernel::__construct"
    public function __construct() {}
}
