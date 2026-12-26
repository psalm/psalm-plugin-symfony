<?php // An input value can be null whatever the default

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag\InputValueCanNullWhateverDefault;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function __invoke(Request $request): void
    {
        $value = $request->request->get('foo', 'bar');
        assertType('null|scalar', $value);
    }
}
