<?php // A service closure returns the service type

namespace AutowireCallable\ServiceClosureReturnsServiceType;

use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

final class Formatter {
    public function format(string $value): string { return $value; }
}

final class Consumer {
    public function __construct(
        #[AutowireServiceClosure(Formatter::class)]
        private \Closure $formatter,
    ) {}

    public function run(string $value): string {
        return ($this->formatter)()->format($value);
    }
}
