<?php // Copied properties keep nullability

namespace AutowireCallable\CopiedPropertiesKeepNullability;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

final class Formatter {
    public function format(string $value): string { return $value; }
}
final class Consumer {
    private ?\Closure $format;

    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        \Closure $format,
    ) { $this->format = $format; }

    public function clear(): void { $this->format = null; }
    public function run(string $value): ?string {
        return null === $this->format ? null : ($this->format)($value);
    }
}
