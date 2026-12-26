<?php // A parameter of the route prefix of the class is displayed

namespace ControllerArgumentTainting\ParameterRoutePrefixClassDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{blog}')]
final class PostController
{
    #[Route('/posts')]
    public function show(string $blog): Response
    {
        return new Response($blog); // error: TaintedHtml
    }
}
