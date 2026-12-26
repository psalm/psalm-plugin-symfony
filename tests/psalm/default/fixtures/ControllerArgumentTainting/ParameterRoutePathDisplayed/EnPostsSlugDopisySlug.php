<?php // A parameter of the route path is displayed | ['en' => '/posts/{slug}', 'be' => '/dopisy/{slug}']

namespace ControllerArgumentTainting\ParameterRoutePathDisplayed\EnPostsSlugDopisySlug;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route(['en' => '/posts/{slug}', 'be' => '/dopisy/{slug}'])]
    public function show(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
