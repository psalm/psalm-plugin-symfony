<?php // Container get(self::class) should not crash

namespace ContainerService\ContainerGetSelfClassShouldNotCrash;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class SomeService
{
    public function do(): void {}
}

final class App
{
    public function index(ContainerInterface $container): void
    {
        // error: MixedMethodCall "Cannot determine the methods of the object on the left hand side of this expression (object)"
        $container->get(self::class)->index();
    }
}
