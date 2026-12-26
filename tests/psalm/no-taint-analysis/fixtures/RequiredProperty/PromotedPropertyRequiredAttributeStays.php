<?php // A promoted property with the required attribute stays initialized in its constructor without taint analysis.

namespace RequiredProperty\PromotedPropertyRequiredAttributeStays;

use Symfony\Contracts\Service\Attribute\Required;

use function Psalm\Testing\assertType;

final class Dep {
}

final class MyServiceA {
    public int $id;

    public function __construct(#[Required] public Dep $dep) {
        $this->id = spl_object_id($this->dep);
    }
}

final class MyServiceB {
    public Dep $copy;

    public function __construct(#[Required] public Dep $a) {
        $this->copy = $this->a;
        assertType('Dep', $this->copy);
    }
}
