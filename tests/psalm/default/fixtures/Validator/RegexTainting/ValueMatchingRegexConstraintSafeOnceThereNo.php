<?php // A value matching a Regex constraint is safe once there are no violations

namespace Validator\RegexTainting\ValueMatchingRegexConstraintSafeOnceThereNo;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class MyController
{
    public function __invoke(Request $request, ValidatorInterface $validator): Response
    {
        $name = (string) $request->query->get('name');
        $violations = $validator->validate($name, [new Assert\NotBlank(), new Assert\Regex('#^[a-zA-Z0-9 _.\-]+$#D')]);
        if (count($violations) > 0) {
            return new Response('', 400);
        }
        return new Response($name);
    }
}
