<?php // Psalm recognizes return type of services defined in getSubscribedServices

namespace App\Controller;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

use function Psalm\Testing\assertType;

final class DummyController implements ServiceSubscriberInterface
{
    private $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        return [
            // takes container.xml into account
        ];
    }

    public function __invoke()
    {
        $service1 = $this->container->get('dummy_service_with_locator');
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', $service1);

        $service2 = $this->container->get('dummy_service_with_locator2');
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', $service2);

        $service3 = $this->container->get('dummy_service_with_locator3');
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', $service3);
    }
}
