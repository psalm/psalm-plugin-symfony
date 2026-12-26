<?php // A bound method is marked as used

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\BoundMethodMarkedUsed;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

final class Formatter {
    public function format(string $value): string { return $value; }
}
final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Formatter::class)]
        private \Closure $format,
    ) {}

    public function run(string $value): string {
        return ($this->format)($value);
    }
}
$consumer = new Consumer(static fn (string $value): string => $value);
echo $consumer->run('hello');
