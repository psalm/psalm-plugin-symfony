<?php // The method with the name of the parameter gives a closure its signature

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\ClosureHasSignatureOfMethod;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

use function Psalm\Testing\assertType;

interface UrlGenerator
{
    public function generate(string $name): string;
}

interface Router extends UrlGenerator
{
    public function match(string $path): int;
}

/** @template T */
interface GenericFormatter
{
    /**
     * @param T $value
     * @return T
     */
    public function format($value);
}

final class Helpers
{
    /**
     * @template T
     * @param T $value
     * @return T
     */
    public function identity($value) { return $value; }
}

final class Consumer
{
    public function __construct(
        #[AutowireMethodOf(Router::class)]
        private \Closure $match,
        #[AutowireMethodOf(Router::class)]
        private \Closure $generate,

        #[AutowireMethodOf(Helpers::class)]
        private \Closure $identity,
        #[AutowireMethodOf(GenericFormatter::class)]
        private \Closure $format,
    ) {
    }

    public function test(): void
    {
        assertType('\Closure(string): int', $this->match);
        assertType('\Closure(string): string', $this->generate);

        // A closure type cannot hold the templates of a generic method, so it stays as declared
        assertType('\Closure', $this->identity);
        assertType('\Closure', $this->format);

        ($this->generate)(1); // error: InvalidScalarArgument "Argument 1 expects string, but 1 provided"
    }
}

/** @param \Closure(string): int $match */
function construct(\Closure $match, \Closure $any): void
{
    // error: InvalidScalarArgument "Consumer::__construct expects Closure[impure](string):string, but Closure[pure](int):int provided"
    new Consumer($match, static fn (int $value): int => $value, $any, $any);
}
