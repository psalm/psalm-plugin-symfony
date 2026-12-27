<?php // A parameter has the type of its value in the container

namespace ParameterBag;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

use function Psalm\Testing\assertType;

final class MyController extends AbstractController
{
    public function fromParameterBag(ParameterBagInterface $parameterBag): void
    {
        assertType('string', $parameterBag->get('kernel.environment'));
        assertType('bool', $parameterBag->get('debug_enabled'));
        assertType('bool', $parameterBag->get('debug_disabled'));
        assertType('string', $parameterBag->get('version'));
        assertType('int', $parameterBag->get('integer_one'));
        assertType('float', $parameterBag->get('pi'));
        assertType('array<array-key, mixed>', $parameterBag->get('collection'));
        assertType('bool', $parameterBag->get('env_bool'));

        // The type is not known, or there is no such parameter
        assertType('\UnitEnum|array<array-key, mixed>|null|scalar', $parameterBag->get('env_custom_type'));
        assertType('\UnitEnum|array<array-key, mixed>|null|scalar', $parameterBag->get('non_existent_parameter'));
    }

    public function fromController(): void
    {
        assertType('string', $this->getParameter('kernel.environment'));
        assertType('bool', $this->getParameter('debug_enabled'));
        assertType('bool', $this->getParameter('debug_disabled'));
        assertType('string', $this->getParameter('version'));
        assertType('int', $this->getParameter('integer_one'));
        assertType('float', $this->getParameter('pi'));
        assertType('array<array-key, mixed>', $this->getParameter('collection'));
        assertType('bool', $this->getParameter('env_bool'));
    }
}
