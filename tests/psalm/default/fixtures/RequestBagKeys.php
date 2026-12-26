<?php // The keys of all() are strings

// psalm-tester: requires symfony/http-foundation >=7

namespace RequestBagKeys;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

function test(Request $request): void
{
    foreach ($request->attributes->all() as $key => $_value) {
        assertType('string', $key);
    }

    foreach ($request->query->all() as $key => $_value) {
        assertType('string', $key);
    }
}
