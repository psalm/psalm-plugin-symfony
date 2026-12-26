<?php // A compatible interface can use another method name

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\CompatibleInterfaceCanUseAnotherMethodName;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

interface Formatter { public function format(string $value): string; }
interface Converter { public function convert(string $value): string; }

final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        private Converter $format,
    ) {}

    public function run(string $value): string {
        return $this->format->convert($value);
    }
}
