<?php // The properties of an annotation class need no initialization in the constructor

namespace Annotation;

/** @Annotation */
final class MyAnnotation
{
    public string $name;

    public function __construct() {}
}

final class OtherClass
{
    // error: PropertyNotSetInConstructor "Property Annotation\OtherClass::$name is not defined in constructor"
    public string $name;

    public function __construct() {}
}
