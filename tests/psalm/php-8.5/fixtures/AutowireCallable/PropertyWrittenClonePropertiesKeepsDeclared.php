<?php // A property written by a clone with properties keeps its declared type

namespace AutowireCallable\PropertyWrittenClonePropertiesKeepsDeclared;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

final class Formatter {
    public function format(string $value): string { return $value; }
}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private readonly \Closure $format,
    ) {}

    public function withLength(): self {
        return clone($this, ['format' => static fn (string $value): int => \strlen($value)]);
    }

    public function run(string $value): mixed {
        assertType('\Closure', $this->format);

        return ($this->format)($value);
    }
}
