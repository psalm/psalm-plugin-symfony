<?php // Service subscribers accept SubscribedService objects in their returned map

// psalm-tester: requires symfony/service-contracts >=3.2

namespace AutowireLocator\ServiceSubscribersAcceptSubscribedService;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Mailer {}
interface Logger {}
final class Subscriber implements ServiceSubscriberInterface {
    public function __construct(private ContainerInterface $services) {}

    #[\Override]
    public static function getSubscribedServices(): array {
        return [
            new SubscribedService(key: 'mail', type: Mailer::class),
            'optional' => new SubscribedService(type: Logger::class, nullable: true),
        ];
    }

    public function mailer(): Mailer { return $this->services->get('mail'); }
    public function logger(): Logger { return $this->services->get('optional'); }
}
