<?php // PropertyNotSetInConstructor error is raised for a private property with the required attribute, Symfony cannot inject it.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaisedPrivate;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaisedPrivate\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaisedPrivate\MyServiceB or in any private or final methods called in the constructor"
    private MyServiceA $a;

    public function __construct() {}
}
