<?php // Psalm recognizes return type of services fetched name by PHP constants.

namespace ServiceSubscriber\RecognizesReturnTypeServicesFetchedNamePHP;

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
        $service1 = $this->container->get(\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService::CUSTOM_SERVICE_NAME);
        assertType('\Psalm\SymfonyPsalmPlugin\Tests\Fixture\DummyPrivateService', $service1);
    }
}
