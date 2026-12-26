<?php // The argument a route parameter is mapped to is displayed

// psalm-tester: requires symfony/http-kernel >=7

namespace ControllerArgumentTaintingSymfony7\ArgumentRouteParameterMappedDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug:post}')]
    public function show(string $post): Response
    {
        return new Response($post); // error: TaintedHtml
    }
}
