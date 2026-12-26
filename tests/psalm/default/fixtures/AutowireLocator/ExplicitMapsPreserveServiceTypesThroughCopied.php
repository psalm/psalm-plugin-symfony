<?php // Explicit maps preserve service types through copied values

namespace AutowireLocator\ExplicitMapsPreserveServiceTypesThroughCopied;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

interface Mailer {}
interface Logger {}
final class Consumer {
    private ContainerInterface $copied;

    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class, Logger::class])]
        private ContainerInterface $services,
    ) {
        $copy = $services;
        $this->copied = $copy;
    }

    public function mailer(): Mailer { return $this->services->get('mail'); }
    public function copied(): Mailer { return $this->copied->get('mail'); }
    public function logger(): Logger { return $this->services->get(Logger::class); }
}
