<?php // The requirement of a route parameter lets no HTML through | '/posts/{slug<[a-z0-9-]+>}'

namespace ControllerArgumentTainting\RequirementRouteParameterLetsNoHTMLThrough\PostsSlugZ09;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug<[a-z0-9-]+>}')]
    public function show(string $slug): Response
    {
        return new Response($slug);
    }
}
