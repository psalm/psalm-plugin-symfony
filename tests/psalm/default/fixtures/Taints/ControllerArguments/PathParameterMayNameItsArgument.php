<?php // A path parameter that names another argument taints that one, and not the argument of its own name

// psalm-tester: requires symfony/http-kernel >=7

namespace Taints\ControllerArguments\PathParameterMayNameItsArgument;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug:post}')]
    public function named(string $post): Response { return new Response($post); } // error: TaintedHtml

    #[Route('/posts/{slug:post}')]
    public function notNamed(string $slug = ''): Response { return new Response($slug); }

    #[Route('/posts/{slug:post.slug}')]
    // error: TaintedHtml
    public function propertyOfArgument(array $post): Response { return new Response((string) ($post['slug'] ?? '')); }

    // The requirement lets no HTML through
    #[Route('/posts/{slug:post<[a-z]+>}')]
    public function withRequirement(string $post): Response { return new Response($post); }
}
