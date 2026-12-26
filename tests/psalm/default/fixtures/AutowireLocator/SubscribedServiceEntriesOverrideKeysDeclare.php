<?php // SubscribedService entries override keys and declare optional services

// psalm-tester: requires symfony/service-contracts >=3.2

namespace AutowireLocator\SubscribedServiceEntriesOverrideKeysDeclare;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\Attribute\SubscribedService;

interface Mailer {}
interface Logger {}
final class Consumer {
    public function __construct(
        #[AutowireLocator([
            'ignored' => new SubscribedService(key: 'mail', type: Mailer::class),
            new SubscribedService(type: Logger::class),
            new SubscribedService(key: 'optional', type: Logger::class, nullable: true),
        ])]
        private ContainerInterface $services,
    ) {}

    public function mailer(): Mailer { return $this->services->get('mail'); }
    public function logger(): Logger { return $this->services->get(Logger::class); }
    public function optional(): Logger { return $this->services->get('optional'); }
    public function hasOptional(): bool { return $this->services->has('optional'); }
}
