<?php // A method attribute provides the promoted closure signature

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\MethodAttributeProvidesPromotedClosure;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

interface Formatter {
    public function format(string $value): string;
}

final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        private \Closure $format,
    ) {}

    public function run(string $value): string {
        return ($this->format)($value);
    }
}
