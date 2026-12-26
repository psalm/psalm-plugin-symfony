<?php // A parameter of the route path is displayed | '/posts/{slug?none}'

namespace ControllerArgumentTainting\ParameterRoutePathDisplayed\PostsSlugNone;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug?none}')]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
