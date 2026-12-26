<?php // Literal callables preserve optional and variadic parameters

namespace AutowireCallable\LiteralCallablesPreserveOptionalVariadic;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Helpers {
    public function __invoke(int $value): bool { return $value > 0; }
    public static function repeat(string $value, int $times = 1): string {
        return str_repeat($value, $times);
    }
}
function joinValues(string ...$values): string { return implode('', $values); }

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Helpers::class)]
        private \Closure $invoke,
        #[AutowireCallable(callable: [Helpers::class, 'repeat'])]
        private \Closure $repeat,
        #[AutowireCallable(callable: Helpers::class.'::repeat')]
        private \Closure $staticString,
        #[AutowireCallable(callable: 'AutowireCallable\LiteralCallablesPreserveOptionalVariadic\joinValues')]
        private \Closure $join,
        #[AutowireCallable(callable: 'strlen')]
        private \Closure $length,
    ) {}

    public function run(string $value): string {
        if (($this->invoke)(1)) {
            return ($this->repeat)($value, ($this->length)($value));
        }
        return ($this->staticString)(($this->join)($value, '!'));
    }
}
