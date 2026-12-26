<?php // A property given to a parameter taken by value keeps the inferred signature

namespace AutowireCallable\PropertyGivenParameterTakenValueKeepsInferred;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter {
    public function format(string $value): string { return $value; }
}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $format,
    ) {}

    /**
     * @param list<string> $values
     * @return list<mixed>
     */
    public function formatAll(array $values): array {
        return array_map($this->format, $values);
    }

    public function run(int $value): string {
        return ($this->format)($value); // error: InvalidScalarArgument "Argument 1 expects string, but int provided"
    }
}
