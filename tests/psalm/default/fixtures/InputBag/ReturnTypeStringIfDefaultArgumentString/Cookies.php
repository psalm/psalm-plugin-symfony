<?php // Return type is string if default argument is string. | cookies

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag\ReturnTypeStringIfDefaultArgumentString\Cookies;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(Request $request): void
    {
        $string = $request->cookies->get('foo', 'bar');
        assertType('string', $string);
    }
}
