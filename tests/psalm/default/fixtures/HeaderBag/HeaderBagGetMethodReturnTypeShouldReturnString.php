<?php // HeaderBag get method return type should return `string` if default value is provided with string

namespace HeaderBag\HeaderBagGetMethodReturnTypeShouldReturnString;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function index(Request $request): void
    {
        $string = $request->headers->get('string', 'string');
        assertType('string', $string);
    }
}
