<?php // An argument that a controller gets from the path of its route is tainted

namespace Taints\ControllerArguments\PathParametersAreTainted;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class PostRoute extends Route {}

final class PostController
{
    #[Route('/posts/{slug}')]
    public function plain(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    #[Route(path: '/posts/{!slug}')]
    public function important(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    #[Route('/posts/{slug?none}')]
    public function withDefault(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    #[Route(['en' => '/posts/{slug}', 'be' => '/dopisy/{slug}'])]
    public function localized(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    #[PostRoute('/posts/{slug}')]
    public function extendedAttribute(string $slug): Response { return new Response($slug); } // error: TaintedHtml

    // Without a requirement the parameter is anything but a slash, which is also enough to choose a file
    #[Route('/posts/{slug}')]
    public function delete(string $slug): void { unlink('/posts/'.$slug); } // error: TaintedFile

    // An integer cannot hold HTML, and $format is not in the path
    #[Route('/posts/{id}')]
    public function safe(int $id, string $format = 'html'): Response { return new Response($id.$format); }
}

// The route of a class is the prefix of those of its methods
#[Route('/{blog}')]
final class BlogController
{
    #[Route('/posts')]
    public function show(string $blog): Response { return new Response($blog); } // error: TaintedHtml
}

// The route of an invokable controller is that of __invoke(), also of an inherited one
#[Route('/posts/{slug}')]
final class ShowPost
{
    public function __invoke(string $slug): Response { return new Response($slug); } // error: TaintedHtml
}

abstract class ShowContent
{
    public function __invoke(string $slug): Response { return new Response($slug); } // error: TaintedHtml
}

#[Route('/pages/{slug}')]
final class ShowPage extends ShowContent {}
