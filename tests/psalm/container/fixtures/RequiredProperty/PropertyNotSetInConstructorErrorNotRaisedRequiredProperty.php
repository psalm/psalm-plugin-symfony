<?php // PropertyNotSetInConstructor error is not raised for a required property declared in a parent class.

namespace RequiredProperty\PropertyNotSetInConstructorErrorNotRaisedRequiredProperty;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

abstract class MyBaseService {
    #[Required]
    public MyServiceA $a;
}

final class MyServiceB extends MyBaseService {
    public function __construct() {}
}
