<?php // The Route attribute in the Annotation namespace is a route attribute until Symfony 8 removes it

// psalm-tester: requires symfony/routing ^6 || ^7

namespace RouteAnnotation;

use Symfony\Component\Routing\Annotation\Route;

final class MethodRoute
{
    #[Route('/method')]
    public function routed(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method RouteAnnotation\MethodRoute::unused"
    public function unused(): void {}
}

#[Route('/class')]
final class ClassRoute
{
    public function __invoke(): void {}
}
