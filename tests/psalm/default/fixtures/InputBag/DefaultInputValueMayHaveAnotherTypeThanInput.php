<?php // The default of an input value may have another type than the input

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag\DefaultInputValueMayHaveAnotherTypeThanInput;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(Request $request): void
    {
        $value = $request->query->get('foo', false);
        assertType('false|string', $value);
    }
}
