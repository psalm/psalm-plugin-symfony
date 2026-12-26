<?php // PropertyNotSetInConstructor error is raised for a property of a readonly class with the required attribute.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaisedProperty;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final readonly class MyServiceB {
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaisedProperty\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaisedProperty\MyServiceB or in any methods called in the constructor"
    public MyServiceA $a;

    public function __construct() {}
}
