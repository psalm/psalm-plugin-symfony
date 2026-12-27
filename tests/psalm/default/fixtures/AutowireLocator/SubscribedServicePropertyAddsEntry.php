<?php // A property with the SubscribedService attribute and a get hook adds a service to the container of its class

// psalm-tester: requires symfony/service-contracts >=3.7

namespace AutowireLocator\SubscribedServicePropertyAddsEntry;

use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

use function Psalm\Testing\assertType;

interface Mailer {}
interface Logger {}

final class Subscriber implements ServiceSubscriberInterface
{
    use ServiceMethodsSubscriberTrait;

    #[SubscribedService]
    public Mailer $mailer {
        get { return $this->container->get(__METHOD__); }
    }

    #[SubscribedService(key: 'log')]
    public ?Logger $logger {
        get { return $this->container->get('log'); }
    }

    public function test(): void
    {
        assertType('Mailer', $this->container->get(self::class.'::$mailer::get'));
        assertType('Logger', $this->container->get('log'));
    }
}
