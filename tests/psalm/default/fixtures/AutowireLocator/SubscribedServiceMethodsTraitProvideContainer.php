<?php // SubscribedService methods of a trait provide container entries

// psalm-tester: requires symfony/service-contracts >=3.5

namespace AutowireLocator\SubscribedServiceMethodsTraitProvideContainer;

use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Logger {}
trait LoggerAware {
    #[SubscribedService]
    private function logger(): Logger { return $this->container->get(__CLASS__.'::'.__FUNCTION__); }
}
final class Subscriber implements ServiceSubscriberInterface {
    use ServiceMethodsSubscriberTrait, LoggerAware;

    public function run(): Logger {
        $this->container->get('missing'); // error: ServiceNotFound "Service "missing" not found"

        return $this->logger();
    }
}
