<?php // A parameter of the route of an inherited invokable controller is displayed

namespace ControllerArgumentTainting\ParameterRouteInheritedInvokableController;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

abstract class BaseController
{
    public function __invoke(string $slug): Response
    {
        return new Response($slug); // error: TaintedHtml
    }
}

#[Route('/posts/{slug}')]
final class PostController extends BaseController {}
