<?php // The arguments of a callable attribute may name constants

namespace AutowireCallable\ArgumentsCallableAttributeMayNameConstants;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: Names::METHOD)]
        private \Closure $format,
        #[AutowireCallable(callable: [Formatter::class, Names::STATIC_METHOD])]
        private \Closure $repeat,
    ) {}

    public function run(string $value): string {
        return ($this->format)($value).($this->repeat)($value);
    }
}

final class Formatter {
    public function format(string $value): string { return $value; }
    public static function repeat(string $value): string { return $value.$value; }
}

final class Names {
    public const METHOD = 'format';
    public const STATIC_METHOD = 'repeat';
}
