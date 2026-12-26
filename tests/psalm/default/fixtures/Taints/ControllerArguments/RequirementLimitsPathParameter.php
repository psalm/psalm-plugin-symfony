<?php // The requirement of a path parameter removes the taints that its pattern does not let through

namespace Taints\ControllerArguments\RequirementLimitsPathParameter;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class PostController
{
    // In the path
    #[Route('/posts/{slug<[a-z0-9-]+>}')]
    public function characters(string $slug): Response { return new Response($slug); }

    #[Route('/posts/{slug<\d{4}>}')]
    public function digits(string $slug): Response { return new Response($slug); }

    // In the argument of the attribute
    #[Route('/posts/{slug}', requirements: ['slug' => '[a-z0-9-]+'])]
    public function argument(string $slug): Response { return new Response($slug); }

    #[Route('/posts/{slug}', requirements: ['slug' => Requirement::ASCII_SLUG])]
    public function constant(string $slug): Response { return new Response($slug); }

    // Symfony removes the anchors and matches the whole value, so this allows only the two words
    #[Route('/posts/{slug}', requirements: ['slug' => '^draft|published$'])]
    public function alternatives(string $slug): Response { return new Response($slug); }

    // A container parameter that is not known is taken to restrict the value
    #[Route('/{_locale<%app.supported_locales%>}')]
    public function containerParameter(string $_locale): Response { return new Response($_locale); }

    #[Route('/{_locale}', requirements: ['_locale' => '%app.supported_locales%'])]
    public function containerParameterInArgument(string $_locale): Response { return new Response($_locale); }

    // These let HTML through
    #[Route('/posts/{slug}', requirements: ['slug' => '.+'])]
    public function anything(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    // The argument replaces the requirement in the path
    #[Route('/posts/{slug<[a-z]+>}', requirements: ['slug' => Requirement::CATCH_ALL])]
    public function replaced(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    // One route without a requirement is enough
    #[Route('/posts/{slug<[a-z]+>}')]
    #[Route('/articles/{slug}')]
    public function twoRoutes(string $slug): Response { return new Response($slug); } // error: TaintedHtml
}

// The requirements of the class are also those of its methods
#[Route(requirements: ['slug' => '[a-z]+'])]
final class ArticleController
{
    #[Route('/articles/{slug}')]
    public function show(string $slug): Response { return new Response($slug); }
}
