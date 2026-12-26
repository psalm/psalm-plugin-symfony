<?php // A parameter of the route path is displayed | '/posts/{slug}', requirements: ['slug' => '.+']

namespace ControllerArgumentTainting\ParameterRoutePathDisplayed\PostsSlugRequirementsSlug;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug}', requirements: ['slug' => '.+'])]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
