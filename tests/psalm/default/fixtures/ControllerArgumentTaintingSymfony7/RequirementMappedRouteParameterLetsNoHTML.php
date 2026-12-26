<?php // The requirement of a mapped route parameter lets no HTML through

// psalm-tester: requires symfony/http-kernel >=7

namespace ControllerArgumentTaintingSymfony7\RequirementMappedRouteParameterLetsNoHTML;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug:post<[a-z]+>}')]
    public function show(string $post): Response
    {
        return new Response($post);
    }
}
