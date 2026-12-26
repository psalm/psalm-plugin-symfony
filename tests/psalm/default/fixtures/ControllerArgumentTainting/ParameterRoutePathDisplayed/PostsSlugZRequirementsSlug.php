<?php // A parameter of the route path is displayed | '/posts/{slug<[a-z]+>}', requirements: ['slug' => Requirement::CATCH_ALL]

namespace ControllerArgumentTainting\ParameterRoutePathDisplayed\PostsSlugZRequirementsSlug;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class PostController
{
    #[Route('/posts/{slug<[a-z]+>}', requirements: ['slug' => Requirement::CATCH_ALL])]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
