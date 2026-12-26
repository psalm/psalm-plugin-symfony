<?php // The value is still tainted where there are violations

namespace Validator\RegexTainting\ValueStillTaintedWhereThereViolations;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class MyController
{
    public function __invoke(Request $request, ValidatorInterface $validator): Response
    {
        $name = (string) $request->query->get('name');
        $violations = $validator->validate($name, new Assert\Regex(pattern: '#^[a-z]+$#D'));
        if ($violations->count() !== 0) {
            return new Response($name); // error: TaintedHtml
        }
        return new Response('');
    }
}
