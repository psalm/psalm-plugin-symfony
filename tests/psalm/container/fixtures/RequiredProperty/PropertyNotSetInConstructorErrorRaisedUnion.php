<?php // PropertyNotSetInConstructor error is raised for a union typed property with the required attribute, Symfony skips it.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaisedUnion;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaisedUnion\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaisedUnion\MyServiceB or in any methods called in the constructor"
    public MyServiceA|\stdClass $a;

    public function __construct() {}
}
