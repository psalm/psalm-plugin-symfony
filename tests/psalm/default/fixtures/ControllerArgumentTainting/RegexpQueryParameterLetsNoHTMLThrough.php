<?php // The regexp of a query parameter lets no HTML through

namespace ControllerArgumentTainting\RegexpQueryParameterLetsNoHTMLThrough;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class PostController
{
    public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q);
    }
}
