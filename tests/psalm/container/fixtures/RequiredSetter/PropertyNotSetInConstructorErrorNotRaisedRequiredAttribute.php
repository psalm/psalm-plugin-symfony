<?php // PropertyNotSetInConstructor error is not raised when the required attribute is present (without use).

namespace RequiredSetter\PropertyNotSetInConstructorErrorNotRaisedRequiredAttribute;

final class MyServiceA {
}

final class MyServiceB {
    private MyServiceA $a;
    public function __construct(){}

    #[\Symfony\Contracts\Service\Attribute\Required]
    private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
}
