<?php // A property that a clone with properties writes keeps its declared type

namespace AutowireCallable;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

final class Formatter
{
    public function format(string $value): string { return $value; }
}

final class Consumer
{
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private readonly \Closure $written,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private readonly \Closure $notWritten,
    ) {
    }

    public function withLength(): self
    {
        return clone($this, ['written' => static fn (string $value): int => \strlen($value)]);
    }

    public function test(): void
    {
        assertType('\Closure', $this->written);
        assertType('\Closure(string): string', $this->notWritten);
    }
}
