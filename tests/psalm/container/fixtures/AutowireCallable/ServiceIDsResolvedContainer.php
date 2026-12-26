<?php // Service IDs are resolved from the container

namespace AutowireCallable\ServiceIDsResolvedContainer;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

final class Formatter {
    public function format(string $value): string { return $value; }
}
final class Consumer {
    public function __construct(
        #[AutowireCallable(service: 'formatter.alias', method: 'format')]
        private \Closure $format,
        #[AutowireServiceClosure('formatter.alias')]
        private \Closure $formatter,
    ) {}

    public function run(string $value): string {
        return ($this->formatter)()->format(($this->format)($value));
    }
}
