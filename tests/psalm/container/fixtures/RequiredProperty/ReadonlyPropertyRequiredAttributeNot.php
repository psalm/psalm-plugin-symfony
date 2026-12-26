<?php // Readonly property with the required attribute is not considered initialized, Symfony cannot inject it.

namespace RequiredProperty\ReadonlyPropertyRequiredAttributeNot;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    #[Required]
    // error: PropertyNotSetInConstructor "Property RequiredProperty\ReadonlyPropertyRequiredAttributeNot\MyServiceB::$a is not defined in constructor of RequiredProperty\ReadonlyPropertyRequiredAttributeNot\MyServiceB or in any methods called in the constructor"
    public readonly MyServiceA $a;

    public function __construct() {}
}
