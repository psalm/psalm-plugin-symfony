<?php // A Regex constraint that doesn't check the value as given in the Default group doesn't validate it | [new Assert\Regex('#^[a-z]+$#D')], ['strict']

namespace Validator\RegexTainting\RegexConstraintDoesntCheckValueGivenDefault\NewAssertRegexZDStrict;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class MyController
{
    public function __invoke(Request $request, ValidatorInterface $validator): Response
    {
        $name = (string) $request->query->get('name');
        $violations = $validator->validate($name, [new Assert\Regex('#^[a-z]+$#D')], ['strict']);
        if (count($violations) > 0) {
            return new Response('', 400);
        }
        return new Response($name); // error: TaintedHtml
    }
}
