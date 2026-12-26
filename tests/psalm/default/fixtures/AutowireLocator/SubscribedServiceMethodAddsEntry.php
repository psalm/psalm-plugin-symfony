<?php // A method with the SubscribedService attribute adds a service to the container of its class

// psalm-tester: requires symfony/service-contracts >=3.5

namespace AutowireLocator\SubscribedServiceMethodAddsEntry;

use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

use function Psalm\Testing\assertType;

interface Mailer {}
interface Logger {}

class Subscriber implements ServiceSubscriberInterface
{
    use ServiceMethodsSubscriberTrait;

    #[SubscribedService]
    public function mailer(): Mailer { return $this->container->get(__METHOD__); }

    #[SubscribedService(key: 'log')]
    public function logger(): ?Logger { return $this->container->get('log'); }

    public function test(): void
    {
        assertType('Mailer', $this->container->get(__CLASS__.'::mailer'));
        assertType('Logger', $this->container->get('log'));
        $this->container->get('missing'); // error: ServiceNotFound "Service "missing" not found"
    }
}

final class Child extends Subscriber
{
    public function testInherited(): void
    {
        assertType('Mailer', $this->container->get(Subscriber::class.'::mailer'));
    }
}

// The methods of a trait add services to the class that uses it, under each name they have there

trait Services
{
    #[SubscribedService]
    private function logger(): Logger { return $this->container->get(__CLASS__.'::'.__FUNCTION__); }

    #[SubscribedService]
    private function mailer(): Mailer { return $this->container->get(__CLASS__.'::'.__FUNCTION__); }
}

final class UsesTrait implements ServiceSubscriberInterface
{
    use ServiceMethodsSubscriberTrait, Services {
        logger as auditLogger;
    }

    // Without the attribute, it takes the place of the method of the trait
    private function mailer(): Mailer { throw new \LogicException(); }

    public function test(): void
    {
        assertType('Logger', $this->container->get(self::class.'::logger'));
        assertType('Logger', $this->container->get(self::class.'::auditLogger'));
        // error: ServiceNotFound "UsesTrait::mailer" not found"
        $this->container->get(self::class.'::mailer');
    }
}

trait NestedServices
{
    use Services {
        logger as auditLogger;
    }
}

final class UsesNestedTrait implements ServiceSubscriberInterface
{
    use ServiceMethodsSubscriberTrait, NestedServices;

    public function test(): void
    {
        assertType('Mailer', $this->container->get(self::class.'::mailer'));
        assertType('Logger', $this->container->get(self::class.'::logger'));
        assertType('Logger', $this->container->get(self::class.'::auditLogger'));
    }
}
