<?php // A trait method uses the visibility of its adaptation and the using class as self

namespace AutowireCallable\TraitMethodUsesVisibilityAdaptationUsingClass;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

trait FormatterTrait {
    private function format(string $value): string { return $value; }
    public function withPrefix(string $prefix): self { return $this; }
    public function hidden(string $value): string { return $value; }
}
final class Formatter {
    use FormatterTrait {
        format as public;
        hidden as private;
    }
}

final class Consumer {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $format,
        #[AutowireCallable(service: Formatter::class, method: 'withPrefix')]
        private \Closure $withPrefix,
        // error: InvalidAutowireCallable "Method AutowireCallable\TraitMethodUsesVisibilityAdaptationUsingClass\Formatter::hidden() is not public."
        #[AutowireCallable(service: Formatter::class, method: 'hidden')]
        public \Closure $hidden,
    ) {}

    public function run(): Formatter {
        ($this->format)('value');

        return ($this->withPrefix)('prefix');
    }
}
