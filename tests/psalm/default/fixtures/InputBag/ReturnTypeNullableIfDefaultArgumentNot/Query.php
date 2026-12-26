<?php // Return type is nullable if default argument is not provided. | query

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag\ReturnTypeNullableIfDefaultArgumentNot\Query;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(Request $request): void
    {
        $nullableString = $request->query->get('foo');
        assertType('null|string', $nullableString);
    }
}
