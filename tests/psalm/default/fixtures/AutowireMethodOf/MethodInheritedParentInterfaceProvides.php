<?php // A method inherited from a parent interface provides the signature

// psalm-tester: requires symfony/dependency-injection >=7

namespace AutowireMethodOf\MethodInheritedParentInterfaceProvides;

use Symfony\Component\DependencyInjection\Attribute\AutowireMethodOf;

interface UrlGenerator { public function generate(string $name): string; }
interface Router extends UrlGenerator {}

final class Consumer {
    public function __construct(
        #[AutowireMethodOf(Router::class)]
        private \Closure $generate,
    ) {}

    public function home(): string {
        return ($this->generate)('home');
    }

    public function wrong(): string {
        return ($this->generate)(1); // error: InvalidScalarArgument "Argument 1 expects string, but 1 provided"
    }
}
