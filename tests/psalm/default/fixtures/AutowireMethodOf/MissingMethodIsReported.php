<?php // The service has to have a method with the name of the parameter

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\MissingMethodIsReported;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

final class Formatter {}

final class Consumer
{
    public function __construct(
        // error: InvalidAutowireCallable "Method AutowireMethodOf\MissingMethodIsReported\Formatter::missing() does not exist."
        #[AutowireMethodOf(Formatter::class)]
        public \Closure $missing,
    ) {
    }
}

/** @psalm-suppress InvalidAutowireCallable */
final class Suppressed
{
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        public \Closure $missing,
    ) {
    }
}
