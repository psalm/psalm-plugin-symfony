<?php // A static nested in the return type of a class that is not final leaves the signature as declared

namespace AutowireCallable\StaticNestedReturnTypeClassNotFinalLeaves;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

class Money {
    /** @return \Closure(static):bool */
    public function equalTo(): \Closure { return static fn (self $other): bool => true; }
}
final class Euro extends Money {}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Money::class, method: 'equalTo')]
        private \Closure $equalTo,
    ) {}

    public function run(): void {
        $equalTo = $this->equalTo;
        assertType('\Closure[impure]', $equalTo);
    }
}
