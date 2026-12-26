<?php // A locator takes precedence over the global container

namespace AutowireLocator\LocatorTakesPrecedenceOverGlobalContainer;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

interface Mailer {}
interface Logger {}
final class Consumer {
    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class])]
        private ContainerInterface $services,
    ) {}

    public function mailer(): Mailer { return $this->services->get('mail'); }
}
