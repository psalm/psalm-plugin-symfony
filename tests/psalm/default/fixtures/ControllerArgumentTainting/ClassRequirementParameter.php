<?php // The class has the requirement of the parameter

namespace ControllerArgumentTainting\ClassRequirementParameter;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(requirements: ['slug' => '[a-z]+'])]
final class PostController
{
    #[Route('/posts/{slug}')]
    public function show(string $slug): Response
    {
        return new Response($slug);
    }
}
