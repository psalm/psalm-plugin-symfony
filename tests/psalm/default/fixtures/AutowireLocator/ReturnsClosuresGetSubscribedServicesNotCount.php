<?php // Returns of closures in getSubscribedServices() do not count as the map

namespace AutowireLocator\ReturnsClosuresGetSubscribedServicesNotCount;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Logger {}
final class Subscriber implements ServiceSubscriberInterface {
    public function __construct(private ContainerInterface $container) {}

    #[\Override]
    public static function getSubscribedServices(): array {
        $prefix = static function (string $key): string { return 'app.'.$key; };

        return ['logger' => Logger::class];
    }

    // error: ServiceNotFound "Service "missing" not found"
    public function run(): void { $this->container->get('missing'); }
}
