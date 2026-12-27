<?php // createForm() returns a form with the data type of the form type

// psalm-tester: requires symfony/framework-bundle >=6

namespace AbstractController\CreateFormKnowsDataType;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\AbstractType;

use function Psalm\Testing\assertType;

final class Order {}

/** @extends AbstractType<Order> */
final class OrderType extends AbstractType {}

final class MyController extends AbstractController
{
    public function __invoke(): void
    {
        assertType('\Symfony\Component\Form\FormInterface<Order>', $this->createForm(OrderType::class));
    }
}
