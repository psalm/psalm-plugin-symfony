<?php // The container of a service subscriber gives the services that getSubscribedServices() returns

namespace AutowireLocator\SubscriberKnowsItsServices;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface as ServiceContainer;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

use function Psalm\Testing\assertType;

interface Mailer {}
interface Logger {}

final class Subscriber implements ServiceSubscriberInterface
{
    public function __construct(private ContainerInterface $locator)
    {
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        // What a closure returns is not the map
        $prefix = static function (string $key): string { return 'app.'.$key; };

        return ['logger' => Logger::class];
    }

    public function test(ServiceContainer $container): void
    {
        assertType('Logger', $this->locator->get('logger'));
        $this->locator->get('missing'); // error: ServiceNotFound "Service "missing" not found"

        // This is the container of all services
        $container->get('missing');
    }
}

final class SeveralMaps implements ServiceSubscriberInterface
{
    public function __construct(private ContainerInterface $locator)
    {
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        if (interface_exists(Mailer::class)) {
            return ['mailer' => Mailer::class, 'logger' => Logger::class];
        }

        return ['logger' => Logger::class];
    }

    public function test(): void
    {
        // Which map is used is not known, so nothing is checked
        assertType('mixed', $this->locator->get('mailer'));
        assertType('mixed', $this->locator->get('missing'));
    }
}
