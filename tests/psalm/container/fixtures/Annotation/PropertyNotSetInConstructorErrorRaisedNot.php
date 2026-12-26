<?php // PropertyNotSetInConstructor error is raised when it is not an Annotation class.

namespace Annotation\PropertyNotSetInConstructorErrorRaisedNot;

final class Foo
{
    /**
     * @var string
     */
    // error: PropertyNotSetInConstructor "Property Annotation\PropertyNotSetInConstructorErrorRaisedNot\Foo::$foo is not defined in constructor of Annotation\PropertyNotSetInConstructorErrorRaisedNot\Foo or in any methods called in the constructor"
    public $foo;

    public function __construct() {}
}
