<?php // The XML file of the container tells which services exist, their classes and which of them are private

namespace ContainerXml;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\HttpKernelInterface;

use function Psalm\Testing\assertType;

function test(ContainerInterface $container): void
{
    assertType('ContainerInterface', $container->get('service_container'));
    assertType('\Symfony\Component\HttpKernel\HttpKernel', $container->get('http_kernel'));
    // An alias
    assertType('\Symfony\Component\HttpKernel\HttpKernel', $container->get(HttpKernelInterface::class));

    // error: PrivateService "Private service "private_service" used in container::get()"
    $container->get('private_service');
    // error: ServiceNotFound "Service "not_a_service" not found"
    assertType('object', $container->get('not_a_service'));
    // Only get() needs it to exist
    assertType('bool', $container->has('not_a_service'));
}
