<?php // Asserting '$request->getContent()' without any argument returns string

namespace RequestContent\RequestGetContentWithoutAnyArgumentReturns;

use Symfony\Component\HttpFoundation\Request;

use function Psalm\Testing\assertType;

final class App
{
    public function index(Request $request): void
    {
        $content = $request->getContent();
        assertType('string', $content);
    }
}
