<?php // A closure has the signature of the callable that its attribute names

namespace AutowireCallable\ClosureHasSignatureOfItsCallable;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

use function Psalm\Testing\assertType;

// Uses the classes and constants before their declarations, as they can be in files that Psalm scans later
final class Consumer
{
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $method,
        #[AutowireCallable(service: Formatter::class)]
        private \Closure $invoke,
        #[AutowireCallable(callable: [Formatter::class, 'repeat'])]
        private \Closure $staticArray,
        #[AutowireCallable(callable: Formatter::class.'::repeat')]
        private \Closure $staticString,
        #[AutowireCallable(callable: 'AutowireCallable\ClosureHasSignatureOfItsCallable\join_values')]
        private \Closure $function,
        #[AutowireCallable(callable: 'strlen')]
        private \Closure $builtin,

        #[AutowireCallable(service: Formatter::class, method: Names::METHOD)]
        private \Closure $constant,
        #[AutowireCallable(callable: [Formatter::class, Names::STATIC_METHOD])]
        private \Closure $constantInArray,

        #[AutowireCallable(service: Formatter::class, method: 'inherited')]
        private \Closure $inherited,
        #[AutowireCallable(service: Formatter::class, method: 'madePublic')]
        private \Closure $madePublic,
        #[AutowireCallable(service: Formatter::class, method: 'returnsSelf')]
        private \Closure $selfOfTrait,

        #[AutowireCallable(service: Formatter::class, method: 'returnsStatic')]
        private \Closure $staticReturn,
        #[AutowireCallable(service: Formatter::class, method: 'takesStatic')]
        private \Closure $staticParameter,

        #[AutowireServiceClosure(Formatter::class)]
        private \Closure $service,
    ) {
    }

    public function test(): void
    {
        assertType('\Closure(string): string', $this->method);
        assertType('\Closure(int): bool', $this->invoke);
        assertType('\Closure(string, int=): string', $this->staticArray);
        assertType('\Closure(string, int=): string', $this->staticString);
        assertType('\Closure(string...): string', $this->function);
        assertType('\Closure(string): int<0, max>', $this->builtin);

        assertType('\Closure(string): string', $this->constant);
        assertType('\Closure(string, int=): string', $this->constantInArray);

        assertType('\Closure(string): string', $this->inherited);
        assertType('\Closure(string): string', $this->madePublic);
        assertType('\Closure(): Formatter', $this->selfOfTrait);

        // The class is final, so static is known
        assertType('\Closure(): Formatter', $this->staticReturn);
        assertType('\Closure(Formatter): bool', $this->staticParameter);

        assertType('\Closure(): Formatter', $this->service);

        ($this->method)(1); // error: InvalidScalarArgument "Argument 1 expects string, but 1 provided"
        ($this->staticParameter)(new \stdClass()); // error: InvalidArgument "Formatter, but stdClass provided"
    }
}

abstract class BaseFormatter
{
    public function inherited(string $value): string { return $value; }
}

trait FormatterTrait
{
    private function madePublic(string $value): string { return $value; }
    public function returnsSelf(): self { return $this; }
}

final class Formatter extends BaseFormatter
{
    use FormatterTrait {
        madePublic as public;
    }

    public function __invoke(int $value): bool { return $value > 0; }
    public function format(string $value): string { return $value; }
    public static function repeat(string $value, int $times = 1): string { return str_repeat($value, $times); }
    public function returnsStatic(): static { return $this; }
    /** @param static $other */
    public function takesStatic(self $other): bool { return $other === $this; }
}

function join_values(string ...$values): string { return implode('', $values); }

final class Names
{
    public const METHOD = 'format';
    public const STATIC_METHOD = 'repeat';
}
