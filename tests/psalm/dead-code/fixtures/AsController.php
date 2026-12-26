<?php // Symfony calls the __invoke() method of a class with the AsController attribute

namespace AsController;

use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class MyController
{
    public function __invoke(): void {}

    // error: PossiblyUnusedMethod "Cannot find any calls to method AsController\MyController::unused"
    public function unused(): void {}
}
