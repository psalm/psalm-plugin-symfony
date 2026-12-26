<?php // Direct constructor calls must accept the inferred signature

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\DirectConstructorCallsMustAcceptInferred;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

interface Formatter { public function format(string $value): string; }
final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        public \Closure $format,
    ) {}
}
// error: InvalidScalarArgument "Argument 1 of AutowireMethodOf\DirectConstructorCallsMustAcceptInferred\Consumer::__construct expects Closure[impure](string):string, but Closure[pure](int):int provided"
new Consumer(static fn (int $value): int => $value);
