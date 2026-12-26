<?php // A missing target method honours the suppressions of the class

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\MissingTargetMethodHonoursSuppressionsClass;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

final class Formatter {}
/** @psalm-suppress InvalidAutowireCallable */
final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        public \Closure $missing,
    ) {}
}
