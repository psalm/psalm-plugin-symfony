<?php // Get non-existent parameter

namespace ParameterBag\GetNonExistentParameter;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

use function Psalm\Testing\assertType;

final class Foo
{
    public function __invoke(ParameterBagInterface $parameterBag)
    {
        $nonExistentParameter = $parameterBag->get('non_existent_parameter');
        assertType('\UnitEnum|array<array-key, mixed>|null|scalar', $nonExistentParameter);
    }
}
