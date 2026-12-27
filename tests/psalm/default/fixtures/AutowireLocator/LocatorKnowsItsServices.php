<?php // A locator gives the services of the map in its attribute

namespace AutowireLocator\LocatorKnowsItsServices;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

use function Psalm\Testing\assertType;

interface Mailer {}
interface Logger {}

final class Consumer
{
    private const SERVICES = ['mail' => Mailer::class, 'optional' => '?'.Logger::class];

    private ContainerInterface $copied;

    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class, Logger::class, 'optional' => '?'.Logger::class])]
        private ContainerInterface $services,
        #[AutowireLocator(self::SERVICES)]
        private ContainerInterface $constant,
        // No code names this class, so only the map makes Psalm load it
        #[AutowireLocator(['null_logger' => 'Psr\Log\NullLogger'])]
        private ContainerInterface $vendor,
        #[AutowireLocator(['invalid' => 'Invalid<'])]
        private ContainerInterface $invalid,
    ) {
        $copy = $services;
        $this->copied = $copy;
    }

    public function test(): void
    {
        assertType('Mailer', $this->services->get('mail'));
        assertType('Logger', $this->services->get(Logger::class));
        assertType('Logger', $this->services->get('optional'));
        $this->services->get('missing'); // error: ServiceNotFound "Service "missing" not found"

        assertType('Mailer', $this->constant->get('mail'));
        assertType('Logger', $this->constant->get('optional'));
        assertType('Mailer', $this->copied->get('mail'));
        $this->vendor->get('null_logger')->info('hello');
        assertType('mixed', $this->invalid->get('invalid'));
    }
}

final class OtherContainer implements ContainerInterface
{
    #[\Override]
    public function get(string $id): Logger { throw new \LogicException($id); }
    #[\Override]
    public function has(string $id): bool { return true; }
}

final class Reassigned
{
    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class])]
        ContainerInterface $services,
    ) {
        $copy = $services;
        $services = new OtherContainer();

        assertType('Logger', $services->get('mail'));
        assertType('Mailer', $copy->get('mail'));
    }
}
