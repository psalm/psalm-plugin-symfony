<?php // PropertyNotSetInConstructor error is not raised for a property that is readonly only by the docblock tag.

namespace RequiredProperty\PropertyNotSetInConstructorErrorNotRaisedProperty;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    /** @readonly */
    #[Required]
    public MyServiceA $a;

    public function __construct() {}
}
