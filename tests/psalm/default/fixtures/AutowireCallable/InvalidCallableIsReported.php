<?php // A callable that Symfony cannot call, or not as the declared type says, is reported

namespace AutowireCallable\InvalidCallableIsReported;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter
{
    use FormatterTrait {
        madePrivate as private;
    }

    public function format(string $value): string { return $value; }
    private function hidden(string $value): string { return $value; }
}

trait FormatterTrait
{
    public function madePrivate(string $value): string { return $value; }
}

interface Converter
{
    public function convert(int $value): int;
}

final class Consumer
{
    public function __construct(
        // error: InvalidAutowireCallable "Method AutowireCallable\InvalidCallableIsReported\Formatter::missing() does not exist."
        #[AutowireCallable(service: Formatter::class, method: 'missing')]
        public \Closure $missing,
        // error: InvalidAutowireCallable "Method AutowireCallable\InvalidCallableIsReported\Formatter::hidden() is not public."
        #[AutowireCallable(service: Formatter::class, method: 'hidden')]
        public \Closure $hidden,
        // error: InvalidAutowireCallable "Method AutowireCallable\InvalidCallableIsReported\Formatter::madePrivate() is not public."
        #[AutowireCallable(service: Formatter::class, method: 'madePrivate')]
        public \Closure $madePrivate,
        // error: InvalidAutowireCallable "Method AutowireCallable\InvalidCallableIsReported\Formatter::format() is not static."
        #[AutowireCallable(callable: [Formatter::class, 'format'])]
        public \Closure $notStatic,
        // error: InvalidAutowireCallable "Callable signature is incompatible with AutowireCallable\InvalidCallableIsReported\Converter::convert()."
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public Converter $incompatible,
    ) {}
}

final class SuppressedOnMethod
{
    /** @psalm-suppress InvalidAutowireCallable */
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'missing')]
        public \Closure $missing,
        #[AutowireCallable(service: Formatter::class, method: 'hidden')]
        public \Closure $hidden,
        #[AutowireCallable(callable: [Formatter::class, 'format'])]
        public \Closure $notStatic,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public Converter $incompatible,
    ) {}
}

/** @psalm-suppress InvalidAutowireCallable */
final class SuppressedOnClass
{
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'missing')]
        public \Closure $missing,
        #[AutowireCallable(service: Formatter::class, method: 'hidden')]
        public \Closure $hidden,
        #[AutowireCallable(callable: [Formatter::class, 'format'])]
        public \Closure $notStatic,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public Converter $incompatible,
    ) {}
}
