<?php // Return type is nullable if default argument is not provided. | cookies

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag\ReturnTypeNullableIfDefaultArgumentNot\Cookies;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(Request $request): void
    {
        $nullableString = $request->cookies->get('foo');
        assertType('null|string', $nullableString);
    }
}
