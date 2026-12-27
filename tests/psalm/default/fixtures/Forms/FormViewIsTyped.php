<?php // The variables of a form view that Symfony sets are typed, and others can be added

namespace Forms\FormViewIsTyped;

use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

use function Psalm\Testing\assertType;

/** @param FormView<int> $view */
function everyViewHas(FormView $view): void
{
    assertType('FormView|null', $view->parent);
    assertType('array<int|string, FormView>', $view->children);
    assertType('int|null', $view->vars['value']);
    assertType('array<array-key, mixed>', $view->vars['attr']);

    // The variables that only views of FormType have are optional
    assertType('array{action?: string, attr: array<array-key, mixed>, compound?: bool, data?: mixed, errors?: \Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>|\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator>, help?: \Symfony\Contracts\Translation\TranslatableInterface|null|string, help_attr?: array<array-key, mixed>, help_html?: bool, help_translation_parameters?: array<array-key, mixed>, label_attr?: array<array-key, mixed>, method?: string, required?: bool, submitted?: bool, valid?: bool, value: int|null, ...<array-key, mixed>}', $view->vars);
}

/** @param FormView<int> $view */
function formTypeSets(FormView $view): void
{
    // Views of other types, such as buttons, do not have them
    // error: PossiblyUndefinedArrayOffset "Possibly undefined array key $view->vars['valid'] on array{"
    assertType('bool|null', $view->vars['valid']);

    if (isset($view->vars['errors'])) {
        assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>|\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator>', $view->vars['errors']);
    }
    if (isset($view->vars['valid'], $view->vars['required'], $view->vars['compound'], $view->vars['submitted'])) {
        assertType('bool', $view->vars['valid']);
        assertType('bool', $view->vars['required']);
        assertType('bool', $view->vars['compound']);
        assertType('bool', $view->vars['submitted']);
    }
    if (isset($view->vars['help'], $view->vars['help_attr'], $view->vars['help_html'], $view->vars['help_translation_parameters'])) {
        assertType('\Symfony\Contracts\Translation\TranslatableInterface|string', $view->vars['help']);
        assertType('array<array-key, mixed>', $view->vars['help_attr']);
        assertType('bool', $view->vars['help_html']);
        assertType('array<array-key, mixed>', $view->vars['help_translation_parameters']);
    }
    if (isset($view->vars['data'], $view->vars['label_attr'], $view->vars['method'], $view->vars['action'])) {
        assertType('mixed', $view->vars['data']);
        assertType('array<array-key, mixed>', $view->vars['label_attr']);
        assertType('string', $view->vars['method']);
        assertType('string', $view->vars['action']);
    }
}

/** @param FormView<int> $view */
function otherTypesMaySet(FormView $view): void
{
    assertType('mixed', $view->vars['full_name']);
}

/**
 * @param FormView<int> $view
 * @param FormInterface<int> $form
 */
function mayBeWritten(FormView $view, FormInterface $form): void
{
    $view->vars['random'] = new \stdClass();
    $view->vars['attr']['placeholder'] = 'test';
    $view->vars['attr'][0] = 'Symfony keeps integer keys';
    assertType('\'test\'', $view->vars['attr']['placeholder']);

    $view->vars['errors'] = $form->getErrors();
    $view->vars['errors'] = $form->getErrors(true);
    $view->vars['errors'] = $form->getErrors(true, false);
}
