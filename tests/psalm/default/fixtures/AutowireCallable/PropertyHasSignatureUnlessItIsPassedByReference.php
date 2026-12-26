<?php // A property keeps its declared type if a call takes it by reference, as that can write it

namespace AutowireCallable\PropertyHasSignatureUnlessItIsPassedByReference;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

final class Formatter
{
    public function format(string $value): string { return $value; }
}

final class Consumer
{
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $toFunction,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $toConstructor,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $toMethod,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $toStaticMethod,

        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $byValue,
    ) {
    }

    public function test(): void
    {
        assertType('\Closure', $this->toFunction);
        assertType('\Closure', $this->toConstructor);
        assertType('\Closure', $this->toMethod);
        assertType('\Closure', $this->toStaticMethod);

        assertType('\Closure(string): string', $this->byValue);
    }

    /**
     * @param list<string> $values
     * @return list<mixed>
     */
    public function pass(array $values): array
    {
        replace($this->toFunction);
        new Replacer($this->toConstructor);
        $this->replace(format: $this->toMethod);
        self::replaceStatically($this->toStaticMethod);

        return array_map($this->byValue, $values);
    }

    /** @param-out \Closure $format */
    private function replace(\Closure &$format): void
    {
        $format = static fn (int $value): int => $value;
    }

    /** @param-out \Closure $format */
    private static function replaceStatically(\Closure &$format): void
    {
        $format = static fn (int $value): int => $value;
    }
}

/** @param-out \Closure $format */
function replace(\Closure &$format): void
{
    $format = static fn (int $value): int => $value;
}

final class Replacer
{
    /** @param-out \Closure $format */
    public function __construct(\Closure &$format)
    {
        $format = static fn (int $value): int => $value;
    }
}
