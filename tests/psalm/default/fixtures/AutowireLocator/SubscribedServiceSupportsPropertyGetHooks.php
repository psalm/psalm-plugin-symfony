<?php // SubscribedService supports property get hooks

// psalm-tester: requires symfony/service-contracts >=3.7

namespace AutowireLocator\SubscribedServiceSupportsPropertyGetHooks;

use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceMethodsSubscriberTrait;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Mailer {}
interface Logger {}
final class Subscriber implements ServiceSubscriberInterface {
    use ServiceMethodsSubscriberTrait;

    #[SubscribedService]
    public Mailer $mailer {
        get { return $this->container->get(__METHOD__); }
    }

    #[SubscribedService(key: 'log')]
    public ?Logger $logger {
        get { return $this->container->get('log'); }
    }

    public function mailerFromLocator(): Mailer {
        return $this->container->get(self::class.'::$mailer::get');
    }

    public function loggerFromLocator(): Logger {
        return $this->container->get('log');
    }
}
