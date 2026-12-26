<?php // Only PSR container parameters of a subscriber get its service map

namespace AutowireLocator\PSRContainerParametersSubscriberGetServiceMap;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface as ServiceContainer;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Router {}
final class Subscriber implements ServiceSubscriberInterface {
    public function __construct(private ContainerInterface $locator) {}

    #[\Override]
    public static function getSubscribedServices(): array { return ['router' => Router::class]; }

    public function run(ServiceContainer $container): void {
        $container->get('logger');
        $this->locator->get('logger'); // error: ServiceNotFound "Service "logger" not found"
    }
}
