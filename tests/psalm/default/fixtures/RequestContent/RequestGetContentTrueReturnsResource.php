<?php // Asserting '$request->getContent(true)' returns resource

namespace RequestContent\RequestGetContentTrueReturnsResource;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function index(Request $request): void
    {
        $content = $request->getContent(true);
        assertType('resource', $content);
    }
}
