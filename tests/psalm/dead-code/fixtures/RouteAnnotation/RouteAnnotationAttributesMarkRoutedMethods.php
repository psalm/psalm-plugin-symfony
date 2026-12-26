<?php // Route annotation attributes mark the routed methods as used

// psalm-tester: requires symfony/routing ^6 || ^7

namespace RouteAnnotation\RouteAnnotationAttributesMarkRoutedMethods;

use Symfony\Component\Routing\Annotation\Route;

final class MethodRoutes
{
    #[Route('/a')]
    public function a(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method RouteAnnotation\RouteAnnotationAttributesMarkRoutedMethods\MethodRoutes::unused"
    public function unused(): void {}
}

#[Route('/invokable')]
final class InvokableRoute
{
    public function __invoke(): void {}
}
