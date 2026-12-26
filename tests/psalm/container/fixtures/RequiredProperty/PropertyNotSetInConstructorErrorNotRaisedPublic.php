<?php // PropertyNotSetInConstructor error is not raised for a public typed property with the required attribute (without use).

namespace RequiredProperty\PropertyNotSetInConstructorErrorNotRaisedPublic;

final class MyServiceA {
}

final class MyServiceB {
    #[\Symfony\Contracts\Service\Attribute\Required]
    public MyServiceA $a;

    public function __construct() {}
}
