<?php // Keys set by FormType::buildView() are optional, as other view types do not have them

namespace Forms\FormView\KeysSetFormTypeBuildViewOptionalOtherView;

use Symfony\Component\Form\FormView;

use function Psalm\Testing\assertType;

/** @param FormView<int> $view */
function readVars(FormView $view): void
{
    if (!isset($view->vars['errors']) || !isset($view->vars['valid']) || !isset($view->vars['data']) || !isset($view->vars['required']) || !isset($view->vars['label_attr']) || !isset($view->vars['help']) || !isset($view->vars['help_attr']) || !isset($view->vars['help_html']) || !isset($view->vars['help_translation_parameters']) || !isset($view->vars['compound']) || !isset($view->vars['method']) || !isset($view->vars['action']) || !isset($view->vars['submitted'])) {
        return;
    }

    $errors = $view->vars['errors'];
    $valid = $view->vars['valid'];
    assertType('\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError>|\Symfony\Component\Form\FormErrorIterator<\Symfony\Component\Form\FormError|\Symfony\Component\Form\FormErrorIterator>', $errors);
    $data = $view->vars['data']; // error: MixedAssignment "Unable to determine the type that $data is being assigned to"
    assertType('bool', $valid);
    $required = $view->vars['required'];
    assertType('mixed', $data);
    $labelAttr = $view->vars['label_attr'];
    assertType('bool', $required);
    $help = $view->vars['help'];
    assertType('array<array-key, mixed>', $labelAttr);
    $helpAttr = $view->vars['help_attr'];
    assertType('\Symfony\Contracts\Translation\TranslatableInterface|string', $help);
    $helpHtml = $view->vars['help_html'];
    assertType('array<array-key, mixed>', $helpAttr);
    $helpTranslationParameters = $view->vars['help_translation_parameters'];
    assertType('bool', $helpHtml);
    $compound = $view->vars['compound'];
    assertType('array<array-key, mixed>', $helpTranslationParameters);
    $method = $view->vars['method'];
    assertType('bool', $compound);
    $action = $view->vars['action'];
    assertType('string', $method);
    $submitted = $view->vars['submitted'];
    assertType('string', $action);
    assertType('bool', $submitted);
}

/** @param FormView<int> $view */
function readUnguarded(FormView $view): void
{
    // error: PossiblyUndefinedArrayOffset "Possibly undefined array key $view->vars['valid'] on array{action?: string, attr: array<array-key, mixed>, compound?: bool, data?: mixed, errors?: Symfony\Component\Form\FormErrorIterator<Symfony\Component\Form\FormError>|Symfony\Component\Form\FormErrorIterator<Symfony\Component\Form\FormError|Symfony\Component\Form\FormErrorIterator>, help?: Symfony\Contracts\Translation\TranslatableInterface|null|string, help_attr?: array<array-key, mixed>, help_html?: bool, help_translation_parameters?: array<array-key, mixed>, label_attr?: array<array-key, mixed>, method?: string, required?: bool, submitted?: bool, valid?: bool, value: int|null, ...<array-key, mixed>}"
    $unguarded = $view->vars['valid'];
    assertType('bool|null', $unguarded);
}
