<?php // An aliased trait SubscribedService method provides both names, and an overriding method replaces it

// psalm-tester: requires symfony/service-contracts >=3.5

namespace AutowireLocator\AliasedTraitSubscribedServiceMethodProvides;

use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Logger {}
interface Mailer {}
trait Services {
    #[SubscribedService]
    private function logger(): Logger { return $this->container->get(__CLASS__.'::'.__FUNCTION__); }

    #[SubscribedService]
    private function mailer(): Mailer { return $this->container->get(__CLASS__.'::'.__FUNCTION__); }
}
final class Subscriber implements ServiceSubscriberInterface {
    use ServiceMethodsSubscriberTrait, Services {
        logger as auditLogger;
    }

    private function mailer(): Mailer { throw new \LogicException(); }

    public function run(): void {
        $this->container->get(self::class.'::logger');
        $this->container->get(self::class.'::auditLogger');
        // error: ServiceNotFound "Service "AutowireLocator\AliasedTraitSubscribedServiceMethodProvides\Subscriber::mailer" not found"
        $this->container->get(self::class.'::mailer');
    }
}
