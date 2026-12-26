<?php // The property a route parameter is mapped to is displayed

// psalm-tester: requires symfony/http-kernel >=7

namespace ControllerArgumentTaintingSymfony7\PropertyRouteParameterMappedDisplayed;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug:post.slug}')]
    public function show(array $post): Response
    {
        return new Response((string) ($post['slug'] ?? '')); // error: TaintedHtml
    }
}
