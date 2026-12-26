<?php // Psalm recognizes return type of service got via 'ContainerInterface::get()'.

namespace ContainerService\RecognizesReturnTypeServiceGotViaContainerInterface;

use Symfony\Component\DependencyInjection\ContainerInterface;

final class SomeService
{
    public function do(): void {}
}

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        // error: UndefinedMethod "Method ContainerService\RecognizesReturnTypeServiceGotViaContainerInterface\SomeService::nosuchmethod does not exist"
        $container->get(SomeService::class)->nosuchmethod();
    }
}
