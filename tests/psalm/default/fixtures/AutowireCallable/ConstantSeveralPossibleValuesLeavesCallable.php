<?php // A constant with several possible values leaves the callable as declared

namespace AutowireCallable\ConstantSeveralPossibleValuesLeavesCallable;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Consumer {
    public function __construct(
        #[AutowireCallable(callable: Names::CALLABLE)]
        public \Closure $format,
    ) {}
}

final class Names {
    public const CALLABLE = PHP_VERSION_ID >= 80500 ? 'AutowireCallable\ConstantSeveralPossibleValuesLeavesCallable\Formatter::unknown' : 'AutowireCallable\ConstantSeveralPossibleValuesLeavesCallable\Formatter::format';
}

final class Formatter {
    public static function format(string $value): string { return $value; }
}
