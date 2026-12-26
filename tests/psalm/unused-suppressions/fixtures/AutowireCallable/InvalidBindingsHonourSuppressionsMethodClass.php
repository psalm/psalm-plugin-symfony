<?php // Invalid bindings honour the suppressions of the method and of the class

namespace AutowireCallable\InvalidBindingsHonourSuppressionsMethodClass;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter {
    public function format(string $value): string { return $value; }
    private function hidden(string $value): string { return $value; }
}
interface Converter { public function convert(int $value): int; }

final class MethodSuppression {
    /** @psalm-suppress InvalidAutowireCallable */
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'missing')]
        public \Closure $missing,
        #[AutowireCallable(service: Formatter::class, method: 'hidden')]
        public \Closure $hidden,
        #[AutowireCallable(callable: [Formatter::class, 'format'])]
        public \Closure $notStatic,
    ) {}
}

/** @psalm-suppress InvalidAutowireCallable */
final class ClassSuppression {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'missing')]
        public \Closure $missing,
        #[AutowireCallable(service: Formatter::class, method: 'hidden')]
        public \Closure $hidden,
        #[AutowireCallable(callable: [Formatter::class, 'format'])]
        public \Closure $notStatic,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public Converter $incompatible,
    ) {}
}

final class NoSuppression {
    public function __construct(
        // error: InvalidAutowireCallable "Method AutowireCallable\InvalidBindingsHonourSuppressionsMethodClass\Formatter::missing() does not exist."
        #[AutowireCallable(service: Formatter::class, method: 'missing')]
        public \Closure $missing,
    ) {}
}
