<?php // Instead of a closure, the parameter can be an interface whose only method has the same signature under any name

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\InterfaceAdaptsMethod;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

interface Formatter
{
    public function format(string $value): string;
}

interface StringConverter
{
    public function convert(string $value): string;
}

interface IntConverter
{
    public function convert(int $value): int;
}

final class Compatible
{
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        private StringConverter $format,
    ) {
    }

    public function run(string $value): string
    {
        return $this->format->convert($value);
    }
}

final class Incompatible
{
    public function __construct(
        // error: InvalidAutowireCallable "Callable signature is incompatible with AutowireMethodOf\InterfaceAdaptsMethod\IntConverter::convert()."
        #[AutowireMethodOf(Formatter::class)]
        public IntConverter $format,
    ) {
    }
}
