<?php // A query parameter is displayed

namespace ControllerArgumentTainting\QueryParameterDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    public function show(#[MapQueryParameter] string $q): Response
    {
        return new Response($q); // error: TaintedHtml
    }
}
