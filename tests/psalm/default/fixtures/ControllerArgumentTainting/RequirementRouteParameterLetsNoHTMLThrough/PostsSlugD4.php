<?php // The requirement of a route parameter lets no HTML through | '/posts/{slug<\d{4}>}'

namespace ControllerArgumentTainting\RequirementRouteParameterLetsNoHTMLThrough\PostsSlugD4;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug<\d{4}>}')]
    public function show(string $slug): Response
    {
        return new Response($slug);
    }
}
