<?php // The type of the content of a request depends on the argument

namespace RequestContent;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

function test(Request $request): void
{
    assertType('string', $request->getContent());
    assertType('string', $request->getContent(false));
    assertType('resource', $request->getContent(true));
}
