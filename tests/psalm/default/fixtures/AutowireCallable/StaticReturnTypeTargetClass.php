<?php // A static return type is the target class

namespace AutowireCallable\StaticReturnTypeTargetClass;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Prefixer {
    public function withPrefix(string $prefix): static { return $this; }
}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Prefixer::class, method: 'withPrefix')]
        private \Closure $withPrefix,
    ) {}

    public function run(): Prefixer {
        return ($this->withPrefix)('prefix');
    }
}
