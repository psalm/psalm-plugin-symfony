<?php // Locator definitions can use class constants

namespace AutowireLocator\LocatorDefinitionsCanUseClassConstants;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

interface Mailer {}
interface Logger {}
final class Consumer {
    private const SERVICES = ['mail' => Mailer::class, 'optional' => '?'.Logger::class];

    public function __construct(
        #[AutowireLocator(self::SERVICES)]
        private ContainerInterface $services,
    ) {}

    public function mailer(): Mailer { return $this->services->get('mail'); }
    public function logger(): Logger { return $this->services->get('optional'); }
}
