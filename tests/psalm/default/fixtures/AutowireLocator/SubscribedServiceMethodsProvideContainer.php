<?php // SubscribedService methods provide their container entries

// psalm-tester: requires symfony/service-contracts >=3.5

namespace AutowireLocator\SubscribedServiceMethodsProvideContainer;

use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Mailer {}
interface Logger {}
class Subscriber implements ServiceSubscriberInterface {
    use ServiceMethodsSubscriberTrait;

    #[SubscribedService]
    public function mailer(): Mailer { return $this->container->get(__METHOD__); }

    #[SubscribedService(key: 'log')]
    public function logger(): ?Logger { return $this->container->get('log'); }
}
final class Child extends Subscriber {
    public function inherited(): Mailer {
        return $this->container->get(Subscriber::class.'::mailer');
    }
}
