<?php // Psalm recognizes return type of Symfony parameters for ParameterBag

namespace ParameterBag\RecognizesReturnTypeSymfonyParameters;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

use function Psalm\Testing\assertType;

final class Foo
{
    public function __invoke(ParameterBagInterface $parameterBag)
    {
        $kernelEnvironment = $parameterBag->get('kernel.environment');
        assertType('string', $kernelEnvironment);

        $debugEnabled = $parameterBag->get('debug_enabled');
        assertType('bool', $debugEnabled);

        $debugDisabled = $parameterBag->get('debug_disabled');
        assertType('bool', $debugDisabled);

        $version = $parameterBag->get('version');
        assertType('string', $version);

        $integerOne = $parameterBag->get('integer_one');
        assertType('int', $integerOne);

        $pi = $parameterBag->get('pi');
        assertType('float', $pi);

        $collection1 = $parameterBag->get('collection1');
        assertType('array<array-key, mixed>', $collection1);
    }
}
