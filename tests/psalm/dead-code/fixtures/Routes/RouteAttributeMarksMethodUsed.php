<?php // The Route attribute of a method marks it as used, that of a class its __invoke() method

namespace Routes\RouteAttributeMarksMethodUsed;

use Symfony\Component\Routing\Attribute\Route;

final class MethodRoute
{
    #[Route('/method')]
    public function routed(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method Routes\RouteAttributeMarksMethodUsed\MethodRoute::unused"
    public function unused(): void {}
}

#[Route('/class')]
final class ClassRoute
{
    public function __invoke(): void {}
}
