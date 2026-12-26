<?php // A value that a Regex constraint has no violations for keeps only the taints its pattern lets through

namespace Taints\RegexConstraintMakesValueSafe;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

function regexIsChecked(Request $request, ValidatorInterface $validator): Response
{
    $name = (string) $request->query->get('name');
    $violations = $validator->validate($name, [new Assert\NotBlank(), new Assert\Regex('#^[a-zA-Z0-9 _.\-]+$#D')]);
    if (count($violations) > 0) {
        return new Response($name, 400); // error: TaintedHtml
    }

    return new Response($name);
}

function violationsAreCountedByTheList(Request $request, ValidatorInterface $validator): Response
{
    $name = (string) $request->query->get('name');
    $violations = $validator->validate($name, new Assert\Regex(pattern: '#^[a-z]+$#D'));
    if ($violations->count() !== 0) {
        return new Response($name); // error: TaintedHtml
    }

    return new Response($name);
}

// The constraint does not say that the value, as it is, matches the pattern
function valueIsNotChecked(Request $request, ValidatorInterface $validator): void
{
    $name = (string) $request->query->get('name');

    // No constraint, or another one
    $violations = $validator->validate($name);
    if (count($violations) === 0) {
        new Response($name); // error: TaintedHtml
    }
    $violations = $validator->validate($name, [new Assert\NotBlank()]);
    if (count($violations) === 0) {
        new Response($name); // error: TaintedHtml
    }

    // A pattern that must not match
    $violations = $validator->validate($name, new Assert\Regex(pattern: '#[<>]#', match: false));
    if (count($violations) === 0) {
        new Response($name); // error: TaintedHtml
    }

    // A pattern for the trimmed value
    $violations = $validator->validate($name, new Assert\Regex(pattern: '#^[a-z]+$#D', normalizer: 'trim'));
    if (count($violations) === 0) {
        new Response($name); // error: TaintedHtml
    }

    // A constraint of a group that is not validated
    $violations = $validator->validate($name, new Assert\Regex(pattern: '#^[a-z]+$#D', groups: ['strict']));
    if (count($violations) === 0) {
        new Response($name); // error: TaintedHtml
    }
    $violations = $validator->validate($name, [new Assert\Regex('#^[a-z]+$#D')], ['strict']);
    if (count($violations) === 0) {
        new Response($name); // error: TaintedHtml
    }
}
