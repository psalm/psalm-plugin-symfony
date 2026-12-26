<?php // Assigning getErrors() results to the errors view variable

namespace Forms\FormView\AssigningGetErrorsResultsErrorsViewVariable;

use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;

/**
 * @param FormView<int> $view
 * @param FormInterface<int> $form
 */
function withErrors(FormView $view, FormInterface $form): void
{
    $view->vars['errors'] = $form->getErrors();
    $view->vars['errors'] = $form->getErrors(true);
    $view->vars['errors'] = $form->getErrors(true, false);
}
