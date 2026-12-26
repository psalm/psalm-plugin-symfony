<?php // An incompatible interface adapter is rejected

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\IncompatibleInterfaceAdapterRejected;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

interface Formatter { public function format(string $value): string; }
interface Converter { public function convert(int $value): int; }

final class Consumer {
    public function __construct(
        // error: InvalidAutowireCallable "Callable signature is incompatible with AutowireMethodOf\IncompatibleInterfaceAdapterRejected\Converter::convert()."
        #[AutowireMethodOf(Formatter::class)]
        public Converter $format,
    ) {}
}
