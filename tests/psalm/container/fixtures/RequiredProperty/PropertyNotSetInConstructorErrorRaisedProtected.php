<?php // PropertyNotSetInConstructor error is raised for a protected property with the required attribute, Symfony cannot inject it.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaisedProtected;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaisedProtected\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaisedProtected\MyServiceB or in any methods called in the constructor"
    protected MyServiceA $a;

    public function __construct() {}
}
