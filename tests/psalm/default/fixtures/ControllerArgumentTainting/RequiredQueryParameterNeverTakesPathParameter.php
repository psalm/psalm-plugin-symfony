<?php // A required query parameter never takes the path parameter of its name

namespace ControllerArgumentTainting\RequiredQueryParameterNeverTakesPathParameter;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/{q}')]
    public function show(#[MapQueryParameter(options: ['regexp' => '/^[a-z]+$/D'])] string $q): Response
    {
        return new Response($q);
    }
}
