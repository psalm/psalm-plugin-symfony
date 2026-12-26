<?php // PropertyNotSetInConstructor error is not raised when class is an Annotation class.

namespace Annotation\PropertyNotSetInConstructorErrorNotRaised;

/**
 * @Annotation
 */
final class Foo
{
    /**
     * @var string
     */
    public $foo;

    public function __construct() {}
}
