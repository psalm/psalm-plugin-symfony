<?php // A method inherited from a parent class provides the signature

namespace AutowireCallable\MethodInheritedParentClassProvidesSignature;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

abstract class BaseFormatter {
    public function format(string $value): string { return $value; }
}
final class Formatter extends BaseFormatter {}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $format,
    ) {}

    public function run(): string {
        return ($this->format)(1); // error: InvalidScalarArgument "Argument 1 expects string, but 1 provided"
    }
}
