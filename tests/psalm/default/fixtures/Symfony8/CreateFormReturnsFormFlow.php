<?php // createForm() returns a form flow for the type of a form flow

// psalm-tester: requires symfony/framework-bundle >=8

namespace Symfony8\CreateFormReturnsFormFlow;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Flow\AbstractFlowType;

use function Psalm\Testing\assertType;

final class CheckoutType extends AbstractFlowType {}

final class MyController extends AbstractController
{
    public function __invoke(): void
    {
        assertType('\Symfony\Component\Form\Flow\FormFlowInterface', $this->createForm(CheckoutType::class));
    }
}
