<?php // The requirement of a route parameter lets no HTML through | '/posts/{slug}', requirements: ['slug' => Requirement::ASCII_SLUG]

namespace ControllerArgumentTainting\RequirementRouteParameterLetsNoHTMLThrough\PostsSlugRequirementsSlug;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class PostController
{
    #[Route('/posts/{slug}', requirements: ['slug' => Requirement::ASCII_SLUG])]
    public function show(string $slug): Response
    {
        return new Response($slug);
    }
}
