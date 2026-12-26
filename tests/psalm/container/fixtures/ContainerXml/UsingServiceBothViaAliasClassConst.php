<?php // Using service both via alias and class const

namespace ContainerXml\UsingServiceBothViaAliasClassConst;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class App
{
    public function __invoke(ContainerInterface $container): void
    {
        $container->get('http_kernel');
        $container->get(HttpKernelInterface::class);
    }
}
