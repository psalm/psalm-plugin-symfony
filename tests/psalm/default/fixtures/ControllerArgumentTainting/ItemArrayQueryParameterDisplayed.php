<?php // An item of an array query parameter is displayed

namespace ControllerArgumentTainting\ItemArrayQueryParameterDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    public function show(#[MapQueryParameter] array $tags): Response
    {
        return new Response((string) ($tags['a'] ?? '')); // error: TaintedHtml
    }
}
