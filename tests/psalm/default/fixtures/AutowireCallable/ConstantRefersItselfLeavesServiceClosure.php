<?php // A constant that refers to itself leaves the service closure as declared

namespace AutowireCallable\ConstantRefersItselfLeavesServiceClosure;

use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

final class Consumer {
    public function __construct(
        // error: CircularReference "Constant AutowireCallable\ConstantRefersItselfLeavesServiceClosure\Names::CIRCULAR contains a circular reference"
        // error: MixedArgument "Argument 1 of Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure::__construct cannot be mixed, expecting string"
        #[AutowireServiceClosure(Names::CIRCULAR)]
        public \Closure $formatter,
    ) {}
}

final class Names {
    // error: CircularReference "Constant AutowireCallable\ConstantRefersItselfLeavesServiceClosure\Names::CIRCULAR contains a circular reference"
    public const CIRCULAR = self::CIRCULAR;
}
