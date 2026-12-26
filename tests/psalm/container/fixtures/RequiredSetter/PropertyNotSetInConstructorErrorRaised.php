<?php // PropertyNotSetInConstructor error is raised when the @required annotation is not present.

namespace RequiredSetter\PropertyNotSetInConstructorErrorRaised;

final class MyServiceA {
}

final class MyServiceB {
    // error: PropertyNotSetInConstructor "Property RequiredSetter\PropertyNotSetInConstructorErrorRaised\MyServiceB::$a is not defined in constructor of RequiredSetter\PropertyNotSetInConstructorErrorRaised\MyServiceB or in any private or final methods called in the constructor"
    private MyServiceA $a;
    public function __construct(){}

    private function setMyServiceA(MyServiceA $a): void { $this->a = $a; }
}
