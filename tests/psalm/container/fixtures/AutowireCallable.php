<?php // The service of an attribute can be the id of a service of the container

namespace AutowireCallable;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

use function Psalm\Testing\assertType;

final class Formatter
{
    public function format(string $value): string { return $value; }
}

final class Consumer
{
    public function __construct(
        #[AutowireCallable(service: 'formatter.alias', method: 'format')]
        private \Closure $format,
        #[AutowireServiceClosure('formatter.alias')]
        private \Closure $formatter,
    ) {
    }

    public function test(): void
    {
        assertType('\Closure(string): string', $this->format);
        assertType('\Closure(): Formatter', $this->formatter);
    }
}
