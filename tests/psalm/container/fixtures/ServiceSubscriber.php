<?php // The XML file of the container has the services of a subscriber, whatever getSubscribedServices() returns

namespace ServiceSubscriber;

use Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService;
use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

use function Psalm\Testing\assertType;

final class Subscriber implements ServiceSubscriberInterface
{
    private $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        return [];
    }

    public function test(): void
    {
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', $this->container->get(DummyPrivateService::CUSTOM_SERVICE_NAME));

        // No code may name this class: these also check that the plugin makes Psalm load the classes of the container
        assertType('\Symfony\Component\HttpKernel\HttpCache\Store', $this->container->get('store_by_id'));
        assertType('\Symfony\Component\HttpKernel\HttpCache\Store', $this->container->get('store_by_class'));
        assertType('\Symfony\Component\HttpKernel\HttpCache\Store', $this->container->get('store_closure'));

        // The container has no such service
        assertType('mixed', $this->container->get('missing'));
    }
}
