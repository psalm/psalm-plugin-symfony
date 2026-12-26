<?php // One of the routes has no requirement

namespace ControllerArgumentTainting\RoutesNoRequirement;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug<[a-z]+>}')]
    #[Route('/articles/{slug}')]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
