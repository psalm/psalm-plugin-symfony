<?php // Reassigning a parameter keeps its new type

namespace AutowireLocator\ReassigningParameterKeepsNewType;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

interface Mailer {}
final class Logger {}
final class OtherContainer implements ContainerInterface {
    #[\Override]
    public function get(string $id): Logger { return new Logger(); }
    #[\Override]
    public function has(string $id): bool { return true; }
}
final class Consumer {
    public function __construct(
        #[AutowireLocator(['mail' => Mailer::class])]
        ContainerInterface $services,
    ) {
        $copy = $services;
        $services = new OtherContainer();
        self::acceptLogger($services->get('mail'));
        self::acceptMailer($copy->get('mail'));
    }

    private static function acceptLogger(Logger $logger): void {}
    private static function acceptMailer(Mailer $mailer): void {}
}
