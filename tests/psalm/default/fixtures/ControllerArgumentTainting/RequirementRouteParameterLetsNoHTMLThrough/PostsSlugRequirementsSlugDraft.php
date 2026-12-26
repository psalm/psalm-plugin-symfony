<?php // The requirement of a route parameter lets no HTML through | '/posts/{slug}', requirements: ['slug' => '^draft|published$']

namespace ControllerArgumentTainting\RequirementRouteParameterLetsNoHTMLThrough\PostsSlugRequirementsSlugDraft;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug}', requirements: ['slug' => '^draft|published$'])]
    public function show(string $slug): Response
    {
        return new Response($slug);
    }
}
