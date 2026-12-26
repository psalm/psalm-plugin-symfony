<?php // An unknown locator key is rejected

namespace AutowireLocator\UnknownLocatorKeyRejected;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

interface Mailer {}
final class Consumer {
    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class])]
        private ContainerInterface $services,
    ) {}

    // error: ServiceNotFound "Service "missing" not found"
    public function run(): void { $this->services->get('missing'); }
}
