<?php // A property written elsewhere keeps its declared type

namespace AutowireCallable\PropertyWrittenElsewhereKeepsDeclaredType;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

final class Formatter {
    public function format(string $value): string { return $value; }
}

final class Wither {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $format,
    ) {}

    public function withFormat(\Closure $format): self {
        $clone = clone $this;
        $clone->format = $format;

        return $clone;
    }

    public function run(string $value): mixed {
        return (assertType('\Closure', $this->format))($value);
    }
}

final class Setter {
    private \Closure $format;

    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        \Closure $format,
    ) {
        $this->format = $format;
    }

    public function setFormat(\Closure $format): void {
        $this->format = $format;
    }

    public function run(string $value): mixed {
        return (assertType('\Closure', $this->format))($value);
    }
}

trait FormatWither {
    public function withFormat(\Closure $format): static {
        $clone = clone $this;
        $clone->format = $format;

        return $clone;
    }
}

final class TraitWither {
    use FormatWither;

    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $format,
    ) {}

    public function run(string $value): mixed {
        return (assertType('\Closure', $this->format))($value);
    }
}

final class PublicProperty {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public \Closure $format,
    ) {}
}

function replace(PublicProperty $consumer, \Closure $format): void {
    $consumer->format = $format;
}

class ProtectedProperty {
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        protected \Closure $format,
    ) {}
}

final class ChildProperty extends ProtectedProperty {
    public function setFormat(\Closure $format): void {
        $this->format = $format;
    }
}
