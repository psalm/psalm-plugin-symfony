<?php // The environment of a kernel is a string

namespace Kernel;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel;

use function Psalm\Testing\assertType;

abstract class AppKernel extends Kernel
{
    public function test(): void
    {
        assertType('string', $this->environment);
    }
}

// Psalm analyzes the methods of a trait with the class, so the plugin has to get through this code of Symfony
abstract class MicroKernel extends Kernel
{
    use MicroKernelTrait;
}
