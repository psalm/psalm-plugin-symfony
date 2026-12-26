<?php // HeaderBag get method return type should return `?string`

namespace HeaderBag\HeaderBagGetMethodReturnTypeShouldReturn;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function index(Request $request): void
    {
        $nullableString = $request->headers->get('nullable_string');
        assertType('null|string', $nullableString);
    }
}
