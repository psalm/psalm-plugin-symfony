<?php // A callable attribute provides the parameter signature

namespace AutowireCallable\CallableAttributeProvidesParameterSignature;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter {
    public function format(string $value): string { return $value; }
}

final class Consumer {
    private \Closure $format;

    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        \Closure $format,
    ) {
        $this->format = $format;
    }

    public function run(string $value): string {
        return ($this->format)($value);
    }
}
