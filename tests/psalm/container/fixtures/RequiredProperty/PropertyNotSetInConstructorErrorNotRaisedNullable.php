<?php // PropertyNotSetInConstructor error is not raised for a nullable typed property with the required attribute.

namespace RequiredProperty\PropertyNotSetInConstructorErrorNotRaisedNullable;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    #[Required]
    public ?MyServiceA $a;

    public function __construct() {}
}
