<?php // A property with the Required attribute needs no initialization in the constructor if Symfony can inject it

namespace RequiredProperty;

use Symfony\Contracts\Service\Attribute\Required;

final class Service {}

interface FirstInterface {}
interface SecondInterface {}

final class Consumer
{
    // Symfony injects these

    #[Required]
    public Service $public;

    #[\Symfony\Contracts\Service\Attribute\Required]
    public Service $qualifiedAttribute;

    #[Required]
    public ?Service $nullable;

    /** @readonly */
    #[Required]
    public Service $docblockReadonly;

    // It cannot inject these, or skips them

    public Service $withoutAttribute; // error: PropertyNotSetInConstructor "Consumer::$withoutAttribute is not defined"

    #[Required]
    private Service $private; // error: PropertyNotSetInConstructor "Consumer::$private is not defined"

    #[Required]
    protected Service $protected; // error: PropertyNotSetInConstructor "Consumer::$protected is not defined"

    #[Required]
    public readonly Service $readonly; // error: PropertyNotSetInConstructor "Consumer::$readonly is not defined"

    #[Required]
    public Service|\stdClass $union; // error: PropertyNotSetInConstructor "Consumer::$union is not defined"

    #[Required]
    // error: PropertyNotSetInConstructor "Consumer::$intersection is not defined"
    public FirstInterface&SecondInterface $intersection;

    /** @var Service */
    #[Required]
    public $untyped; // error: PropertyNotSetInConstructor "Consumer::$untyped is not defined"

    public function __construct() {}
}

final readonly class ReadonlyClass
{
    #[Required]
    public Service $service; // error: PropertyNotSetInConstructor "ReadonlyClass::$service is not defined"

    public function __construct() {}
}

// A property of a parent class or a trait is injected too

abstract class ParentClass
{
    #[Required]
    public Service $ofParentClass;
}

trait ServiceTrait
{
    #[Required]
    public Service $ofTrait;
}

final class ChildClass extends ParentClass
{
    use ServiceTrait;

    public function __construct() {}
}
