<?php // The type of an input value depends on the bag and on the default

// psalm-tester: requires symfony/http-foundation >=6

namespace InputBag;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

function test(Request $request): void
{
    assertType('null|string', $request->query->get('foo'));
    assertType('null|string', $request->cookies->get('foo'));
    assertType('null|scalar', $request->request->get('foo'));

    assertType('string', $request->query->get('foo', 'bar'));
    assertType('string', $request->cookies->get('foo', 'bar'));
    assertType('false|string', $request->query->get('foo', false));

    // The body can hold null, whatever the default
    assertType('null|scalar', $request->request->get('foo', 'bar'));
}
