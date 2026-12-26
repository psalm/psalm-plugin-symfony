<?php // Return type is nullable for request property if default argument is not provided.

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag\ReturnTypeNullableRequestPropertyIfDefault;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(Request $request): void
    {
        $nullableScalar = $request->request->get('foo');
        assertType('null|scalar', $nullableScalar);
    }
}
