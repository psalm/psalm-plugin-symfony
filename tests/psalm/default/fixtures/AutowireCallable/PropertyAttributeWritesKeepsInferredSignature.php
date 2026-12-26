<?php // A property that only the attribute writes keeps the inferred signature

namespace AutowireCallable\PropertyAttributeWritesKeepsInferredSignature;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter {
    public function format(string $value): string { return $value; }
}

class PrivateProperty {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $format,
    ) {}

    public function run(): string {
        return ($this->format)(1); // error: InvalidScalarArgument "Argument 1 expects string, but 1 provided"
    }
}

final class ChildOfPrivateProperty extends PrivateProperty {}

final class ReadonlyProperty {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public readonly \Closure $format,
    ) {}
}

function run(ReadonlyProperty $consumer): string {
    return ($consumer->format)(2); // error: InvalidScalarArgument "Argument 1 expects string, but 2 provided"
}
