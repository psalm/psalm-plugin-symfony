<?php // A static parameter is the target class when it is final

namespace AutowireCallable\StaticParameterTargetClassFinal;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Money {
    /** @param static $other */
    public function add(self $other): static { return $other; }
}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Money::class, method: 'add')]
        private \Closure $add,
    ) {}

    public function run(): Money {
        // error: InvalidArgument "Argument 1 expects AutowireCallable\StaticParameterTargetClassFinal\Money, but stdClass provided"
        return ($this->add)(new \stdClass());
    }
}
