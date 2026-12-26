<?php // A property has the signature of the callable, unless something else than the parameter with the attribute writes it

namespace AutowireCallable\PropertyHasSignatureUnlessItIsWritten;

use Symfony\Component\DependencyInjection\Attribute\AutowireCallable;

use function Psalm\Testing\assertType;

final class Formatter
{
    public function format(string $value): string { return $value; }
}

final class Consumer
{
    use SetsClosure;

    private \Closure $copied;
    private ?\Closure $nullable;
    private \Closure $copiedAndSet;

    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $promoted,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public readonly \Closure $readonly,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        \Closure $copied,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        \Closure $nullable,

        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $set,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $setOnClone,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $setByTrait,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        \Closure $copiedAndSet,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        public \Closure $public,
    ) {
        // The parameter has the signature in any case
        assertType('\Closure(string): string', $copied);
        assertType('\Closure(string): string', $public);
        $this->copied = $copied;
        $this->nullable = $nullable;
        $this->copiedAndSet = $copiedAndSet;
    }

    public function test(): void
    {
        assertType('\Closure(string): string', $this->promoted);
        assertType('\Closure(string): string', $this->readonly);
        assertType('\Closure(string): string', $this->copied);
        // write() sets it to null, which is not another closure
        assertType('\Closure(string): string|null', $this->nullable);

        assertType('\Closure', $this->set);
        assertType('\Closure', $this->setOnClone);
        assertType('\Closure', $this->setByTrait);
        assertType('\Closure', $this->copiedAndSet);
        // Any code can write it
        assertType('\Closure', $this->public);
    }

    public function write(\Closure $format): self
    {
        $this->set = $format;
        $this->copiedAndSet = $format;
        $this->nullable = null;

        $clone = clone $this;
        $clone->setOnClone = $format;

        return $clone;
    }
}

trait SetsClosure
{
    public function setByTrait(\Closure $format): void
    {
        $this->setByTrait = $format;
    }
}

function replace(Consumer $consumer, \Closure $format): void
{
    $consumer->public = $format;
}

class ParentConsumer
{
    public function __construct(
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        private \Closure $private,
        #[AutowireCallable(service: Formatter::class, method: 'format')]
        protected \Closure $protected,
    ) {
    }

    public function test(): void
    {
        assertType('\Closure(string): string', $this->private);
        assertType('\Closure', $this->protected);
    }
}

final class ChildConsumer extends ParentConsumer
{
    public function write(\Closure $format): void
    {
        $this->protected = $format;
    }
}
