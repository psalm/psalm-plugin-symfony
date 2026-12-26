<?php // Route attributes mark the routed methods as used

namespace Routes\RouteAttributesMarkRoutedMethodsUsed;

use Symfony\Component\Routing\Attribute\Route;

final class MethodRoutes
{
    #[Route('/a')]
    public function a(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Routes\RouteAttributesMarkRoutedMethodsUsed\MethodRoutes::unused"
    public function unused(): void {}
}

// a class route without method routes routes __invoke
#[Route('/invokable')]
final class InvokableRoute
{
    public function __invoke(): void {}
}

#[\Symfony\Component\HttpKernel\Attribute\AsController]
final class AsControllerInvokable
{
    public function __invoke(): void {}
}
