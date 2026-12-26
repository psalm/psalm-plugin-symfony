<?php // PropertyNotSetInConstructor error is raised for an untyped property with the required attribute, Symfony skips it.

namespace RequiredProperty\PropertyNotSetInConstructorErrorRaisedUntyped;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    /** @var MyServiceA */
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\PropertyNotSetInConstructorErrorRaisedUntyped\MyServiceB::$a is not defined in constructor of RequiredProperty\PropertyNotSetInConstructorErrorRaisedUntyped\MyServiceB or in any methods called in the constructor"
    public $a;

    public function __construct() {}
}
