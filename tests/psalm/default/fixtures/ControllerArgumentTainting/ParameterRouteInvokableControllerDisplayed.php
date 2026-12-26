<?php // A parameter of the route of an invokable controller is displayed

namespace ControllerArgumentTainting\ParameterRouteInvokableControllerDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/posts/{slug}')]
final class PostController
{
    public function __invoke(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}
