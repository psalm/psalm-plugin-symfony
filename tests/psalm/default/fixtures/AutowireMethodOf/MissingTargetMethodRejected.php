<?php // A missing target method is rejected

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\MissingTargetMethodRejected;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

final class Formatter {}
final class Consumer {
    public function __construct(
        // error: InvalidAutowireCallable "Method AutowireMethodOf\MissingTargetMethodRejected\Formatter::missing() does not exist."
        #[AutowireMethodOf(Formatter::class)]
        public \Closure $missing,
    ) {}
}
