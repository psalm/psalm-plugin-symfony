<?php // PropertyNotSetInConstructor error is not raised for a required property declared in a trait.

namespace RequiredProperty\PropertyNotSetInConstructorErrorNotRaisedRequired;

use Symfony\Contracts\Service\Attribute\Required;

final class MyServiceA {
}

trait MyTrait {
    #[Required]
    public MyServiceA $a;
}

final class MyServiceB {
    use MyTrait;

    public function __construct() {}
}
