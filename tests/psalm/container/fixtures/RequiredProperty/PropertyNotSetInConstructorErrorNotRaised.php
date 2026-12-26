<?php // PropertyNotSetInConstructor error is not raised for a public typed property with the required attribute (with use).

namespace RequiredProperty\PropertyNotSetInConstructorErrorNotRaised;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

final class MyServiceB {
    #[Required]
    public MyServiceA $a;

    public function __construct() {}
}
