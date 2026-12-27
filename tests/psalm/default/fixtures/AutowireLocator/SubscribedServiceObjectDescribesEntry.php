<?php // A SubscribedService object in a map gives the key and the type of a service

// psalm-tester: requires symfony/service-contracts >=3.2

namespace AutowireLocator\SubscribedServiceObjectDescribesEntry;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

use function Psalm\Testing\assertType;

interface Mailer {}
interface Logger {}

final class Consumer
{
    public function __construct(
        #[AutowireLocator([
            'ignored' => new SubscribedService(key: 'mail', type: Mailer::class),
            new SubscribedService(type: Logger::class),
            new SubscribedService(key: 'optional', type: Logger::class, nullable: true),
        ])]
        private ContainerInterface $services,
    ) {
    }

    public function test(): void
    {
        assertType('Mailer', $this->services->get('mail'));
        $this->services->get('ignored'); // error: ServiceNotFound "Service "ignored" not found"
        assertType('Logger', $this->services->get(Logger::class));

        assertType('Logger', $this->services->get('optional'));
        assertType('bool', $this->services->has('optional'));
    }
}

final class Subscriber implements ServiceSubscriberInterface
{
    public function __construct(private ContainerInterface $services)
    {
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        return [
            new SubscribedService(key: 'mail', type: Mailer::class),
            'optional' => new SubscribedService(type: Logger::class, nullable: true),
        ];
    }

    public function test(): void
    {
        assertType('Mailer', $this->services->get('mail'));
        assertType('Logger', $this->services->get('optional'));
        assertType('bool', $this->services->has('optional'));
    }
}
