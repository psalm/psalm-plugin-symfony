<?php // AsController invokable class is marked as used

namespace AsController\AsControllerInvokableClassMarkedUsed;

use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class InvokableController
{
    public function __invoke(): void
    {
    }
}
