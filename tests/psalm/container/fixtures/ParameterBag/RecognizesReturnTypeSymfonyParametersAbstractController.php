<?php // Psalm recognizes return type of Symfony parameters for AbstractController

namespace ParameterBag\RecognizesReturnTypeSymfonyParametersAbstractController;

use function Psalm\Testing\assertType;

final class Foo extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    public function __invoke()
    {
        $kernelEnvironment = $this->getParameter('kernel.environment');
        assertType('string', $kernelEnvironment);

        $debugEnabled = $this->getParameter('debug_enabled');
        assertType('bool', $debugEnabled);

        $debugDisabled = $this->getParameter('debug_disabled');
        assertType('bool', $debugDisabled);

        $version = $this->getParameter('version');
        assertType('string', $version);

        $integerOne = $this->getParameter('integer_one');
        assertType('int', $integerOne);

        $pi = $this->getParameter('pi');
        assertType('float', $pi);

        $collection1 = $this->getParameter('collection1');
        assertType('array<array-key, mixed>', $collection1);
    }
}
