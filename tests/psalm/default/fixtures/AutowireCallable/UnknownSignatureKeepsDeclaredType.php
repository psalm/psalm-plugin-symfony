<?php // A closure stays as declared if the signature of its callable is not certain

namespace AutowireCallable\UnknownSignatureKeepsDeclaredType;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

use function Psalm\Testing\assertType;

final class MagicService
{
    /** @param list<mixed> $arguments */
    public function __call(string $name, array $arguments): string { return $name; }
}

final class MagicHelper
{
    /** @param list<mixed> $arguments */
    public static function __callStatic(string $name, array $arguments): string { return $name; }
}

class Money
{
    /** @param static $other */
    public function equals($other): bool { return true; }
    /** @param ?static $other */
    public function equalsNullable($other): bool { return true; }
    /** @param list<static> $others */
    public function equalsAll($others): bool { return true; }
    /** @return \Closure(static): bool */
    public function comparator(): \Closure { return static fn (self $other): bool => true; }
}

final class Euro extends Money {}

final class Names
{
    public const DEPENDS_ON_PHP_VERSION = PHP_VERSION_ID >= 80500 ? 'strlen' : 'strtolower';
    // error: CircularReference "Names::CIRCULAR contains a circular reference"
    public const CIRCULAR = self::CIRCULAR;
}

final class Consumer
{
    public function __construct(
        #[AutowireCallable(service: MagicService::class, method: 'format')]
        private \Closure $magic,
        #[AutowireCallable(callable: [MagicHelper::class, 'format'])]
        private \Closure $staticMagic,

        #[AutowireCallable(service: Money::class, method: 'equals')]
        private \Closure $static,
        #[AutowireCallable(service: Money::class, method: 'equalsNullable')]
        private \Closure $nullableStatic,
        #[AutowireCallable(service: Money::class, method: 'equalsAll')]
        private \Closure $listOfStatic,
        #[AutowireCallable(service: Money::class, method: 'comparator')]
        private \Closure $staticInReturn,

        #[AutowireCallable(callable: Names::DEPENDS_ON_PHP_VERSION)]
        private \Closure $severalValues,
        // error: CircularReference "Names::CIRCULAR contains a circular reference"
        // error: MixedArgument "AutowireServiceClosure::__construct cannot be mixed, expecting string"
        #[AutowireServiceClosure(Names::CIRCULAR)]
        private \Closure $circular,
    ) {
    }

    public function test(): void
    {
        assertType('\Closure', $this->magic);
        assertType('\Closure', $this->staticMagic);

        // The service can be a Euro, for which static is another class
        assertType('\Closure', $this->static);
        assertType('\Closure', $this->nullableStatic);
        assertType('\Closure', $this->listOfStatic);
        assertType('\Closure', $this->staticInReturn);

        assertType('\Closure', $this->severalValues);
        assertType('\Closure', $this->circular);
    }
}
