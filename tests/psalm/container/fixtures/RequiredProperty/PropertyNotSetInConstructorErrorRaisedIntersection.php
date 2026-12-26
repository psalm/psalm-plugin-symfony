<?php // PropertyNotSetInConstructor error is raised for an intersection typed property with the required attribute, Symfony skips it.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaisedIntersection;

use Symfony\Contracts\Service\Attribute\Required;

interface MyInterfaceA {
}

interface MyInterfaceB {
}

final class MyServiceB {
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaisedIntersection\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaisedIntersection\MyServiceB or in any methods called in the constructor"
    public MyInterfaceA&MyInterfaceB $a;

    public function __construct() {}
}
