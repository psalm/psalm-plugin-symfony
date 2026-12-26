<?php // A static parameter of a class that is not final leaves the signature as declared | list<static>

namespace AutowireCallable\StaticParameterClassNotFinalLeavesSignature\ListStatic;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

class Money {
    /** @param list<static> $other */
    public function equals($other): bool { return true; }
}
final class Euro extends Money {}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Money::class, method: 'equals')]
        private \Closure $equals,
    ) {}

    public function run(): void {
        $equals = $this->equals;
        assertType('\Closure[impure]', $equals);
    }
}
