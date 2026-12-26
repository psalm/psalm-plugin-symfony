<?php // A string of a mapped list is displayed

// psalm-tester: requires symfony/http-kernel >=7

namespace ControllerArgumentTaintingSymfony7\StringMappedListDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

final class PostController
{
    /** @param list<string> $tags */
    public function show(#[MapRequestPayload(type: 'string')] array $tags): Response
    {
        return new Response($tags[0] ?? ''); // error: TaintedHtml
    }
}
