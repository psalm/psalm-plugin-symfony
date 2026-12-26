<?php // PropertyNotSetInConstructor error is raised when the required attribute is not present.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaised;

final class MyServiceA {
}

final class MyServiceB {
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaised\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaised\MyServiceB or in any methods called in the constructor"
    public MyServiceA $a;

    public function __construct() {}
}
