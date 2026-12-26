<?php // A promoted property with #[Required] stays initialized in its constructor, also without taint analysis

namespace RequiredProperty;

use Symfony\Contracts\Service\Attribute\Required;

use function Psalm\Testing\assertType;

final class Dependency {}

final class Service
{
    public int $id;
    public Dependency $copy;

    public function __construct(#[Required] public Dependency $dependency)
    {
        $this->id = spl_object_id($this->dependency);
        $this->copy = $this->dependency;
        assertType('Dependency', $this->copy);
    }
}
