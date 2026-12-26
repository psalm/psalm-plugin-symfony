<?php // Magic methods keep their declared types

namespace AutowireCallable\MagicMethodsKeepDeclaredTypes;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter {
    /** @param list<mixed> $arguments */
    public function __call(string $name, array $arguments): string { return $name; }
}
final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format', lazy: false)]
        public \Closure $format,
    ) {}
}
