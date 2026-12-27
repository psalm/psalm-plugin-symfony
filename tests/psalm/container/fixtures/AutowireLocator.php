<?php // The map of a locator tells the type of a service, even if the container has another service with the same id

namespace AutowireLocator;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

use function Psalm\Testing\assertType;

interface Mailer {}
interface Logger {}

final class Consumer
{
    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class])]
        private ContainerInterface $services,
    ) {
    }

    public function test(): void
    {
        assertType('Mailer', $this->services->get('mail'));
    }
}
