<?php // A mapped route parameter is not given to the argument of its name

// psalm-tester: requires symfony/http-kernel >=7

namespace ControllerArgumentTaintingSymfony7\MappedRouteParameterNotGivenArgumentName;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug:post}')]
    public function show(string $slug = ''): Response
    {
        return new Response($slug);
    }
}
