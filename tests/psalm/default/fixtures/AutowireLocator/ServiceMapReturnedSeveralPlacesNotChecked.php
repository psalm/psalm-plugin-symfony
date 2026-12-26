<?php // A service map returned from several places is not checked

namespace AutowireLocator\ServiceMapReturnedSeveralPlacesNotChecked;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

interface Mailer {}
interface Logger {}
final class Subscriber implements ServiceSubscriberInterface {
    public function __construct(private ContainerInterface $container) {}

    #[\Override]
    public static function getSubscribedServices(): array {
        if (interface_exists(Mailer::class)) {
            return ['mailer' => Mailer::class, 'logger' => Logger::class];
        }

        return ['logger' => Logger::class];
    }

    public function run(): void { $this->container->get('mailer'); }
}
