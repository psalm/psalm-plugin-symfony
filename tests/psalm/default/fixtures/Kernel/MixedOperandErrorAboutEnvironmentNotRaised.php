<?php // MixedOperand error about $environment is not raised

namespace Kernel\MixedOperandErrorAboutEnvironmentNotRaised;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

abstract class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->import('../config/{packages}/' . $this->environment . '/*.yaml');
    }
}
