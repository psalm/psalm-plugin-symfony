<?php // The method that an attribute binds to a parameter is used

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

final class Formatter
{
    public function format(string $value): string { return $value; }

    // error: PossiblyUnusedMethod "Cannot find any calls to method AutowireMethodOf\Formatter::unused"
    public function unused(): void {}
}

final class Consumer
{
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        private \Closure $format,
    ) {
    }

    public function run(string $value): string
    {
        return ($this->format)($value);
    }
}

echo (new Consumer(static fn (string $value): string => $value))->run('hello');
