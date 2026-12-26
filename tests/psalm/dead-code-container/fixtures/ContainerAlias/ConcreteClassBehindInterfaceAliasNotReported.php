<?php // Concrete class behind an interface alias is not reported as unused

namespace ContainerAlias\ConcreteClassBehindInterfaceAliasNotReported\App\Contract;

interface FooInterface
{
    public function run(): void;
}

namespace ContainerAlias\ConcreteClassBehindInterfaceAliasNotReported\App\Service;

use ContainerAlias\ConcreteClassBehindInterfaceAliasNotReported\App\Contract\FooInterface;

final class Foo implements FooInterface
{
    public function __construct() {}

    #[\Override]
    public function run(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method ContainerAlias\ConcreteClassBehindInterfaceAliasNotReported\App\Service\Foo::unused"
    public function unused(): void {}
}

namespace ContainerAlias\ConcreteClassBehindInterfaceAliasNotReported\App\Controller;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class Controller {
    public function __invoke(\ContainerAlias\ConcreteClassBehindInterfaceAliasNotReported\App\Contract\FooInterface $service): void {
        $service->run();
    }
}
