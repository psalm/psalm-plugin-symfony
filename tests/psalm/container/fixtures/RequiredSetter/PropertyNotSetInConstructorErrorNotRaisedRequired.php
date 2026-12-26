<?php // PropertyNotSetInConstructor error is not raised when the required attribute is present (with use).

namespace RequiredSetter\PropertyNotSetInConstructorErrorNotRaisedRequired;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    private MyServiceA $a;
    public function __construct(){}

    #[Required]
    private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
}
