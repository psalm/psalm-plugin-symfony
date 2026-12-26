<?php // PropertyNotSetInConstructor error is not raised when the @required annotation is present.

namespace RequiredSetter\PropertyNotSetInConstructorErrorNotRaised;

final class MyServiceA {
}

final class MyServiceB {
    private MyServiceA $a;
    public function __construct(){}

    /** @required */
    private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
}
