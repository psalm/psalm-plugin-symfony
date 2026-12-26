<?php // Generic callables keep their declared types

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\GenericCallablesKeepDeclaredTypes;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

use function Psalm\Testing\assertType;

/** @template T */
interface GenericFormatter {
    /**
     * @param T $value
     * @return T
     */
    public function format($value);
}
final class Helpers {
    /**
     * @template T
     * @param T $value
     * @return T
     */
    public function identity($value) { return $value; }
}
final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Helpers::class)]
        private \Closure $identity,
        #[AutowireMethodOf(GenericFormatter::class)]
        private \Closure $format,
    ) {}

    public function run(string $value): void {
        assertType('\Closure', $this->identity)($value);
        assertType('\Closure', $this->format)($value);
    }
}
