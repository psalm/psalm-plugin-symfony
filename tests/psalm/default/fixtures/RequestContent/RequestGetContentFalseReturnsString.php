<?php // Asserting '$request->getContent(false)' returns string

namespace RequestContent\RequestGetContentFalseReturnsString;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function index(Request $request): void
    {
        $content = $request->getContent(false);
        assertType('string', $content);
    }
}
