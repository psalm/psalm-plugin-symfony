<?php // createForm() returns a form flow for a form flow type

// psalm-tester: requires symfony/framework-bundle >=8

namespace Symfony8\CreateFormReturnsFormFlowFormFlowType;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Flow\AbstractFlowType;

use function Psalm\Testing\assertType;

final class CheckoutType extends AbstractFlowType
{
}

final class CheckoutController extends AbstractController
{
    public function __invoke(): void
    {
        $flow = $this->createForm(CheckoutType::class);
        $flow->getStepForm();
        assertType('\Symfony\Component\Form\Flow\FormFlowInterface', $flow);
    }
}
