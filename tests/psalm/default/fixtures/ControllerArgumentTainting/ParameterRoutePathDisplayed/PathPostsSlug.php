<?php // A parameter of the route path is displayed | path: '/posts/{!slug}'

namespace ControllerArgumentTainting\ParameterRoutePathDisplayed\PathPostsSlug;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route(path: '/posts/{!slug}')]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
