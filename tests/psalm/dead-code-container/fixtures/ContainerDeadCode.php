<?php // The container constructs its services and calls the methods that its XML file names

namespace ContainerDeadCode;

use Symfony\Component\HttpKernel\Attribute\AsController;

final class Setters
{
    public function __construct() {}
    public function setLogger(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method ContainerDeadCode\Setters::unused"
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

// The controller only names the interface, for which the container has an alias

interface Contract
{
    public function run(): void;
}

final class BehindAlias implements Contract
{
    public function __construct() {}

    #[\Override]
    public function run(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method ContainerDeadCode\BehindAlias::unused"
    public function unused(): void {}
}

#[AsController]
final class MyController
{
    public function __invoke(Contract $service): void
    {
        $service->run();
    }
}

// The container does not construct these

// The kernel, a synthetic service
final class Kernel
{
    // error: PossiblyUnusedMethod "Cannot find any calls to method ContainerDeadCode\Kernel::__construct"
    public function __construct() {}
}

// An abstract service
// error: UnusedClass "Class ContainerDeadCode\Template is never used"
final class Template
{
    public function __construct() {}
}

// A service that the compiler removed as unused, which only its log tells
// error: UnusedClass "Class ContainerDeadCode\Removed is never used"
final class Removed
{
    public function __construct() {}
}
