<?php // A route parameter without a requirement is used as a file name

namespace ControllerArgumentTainting\RouteParameterWithoutRequirementUsedFileName;

use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{slug}')]
    public function show(string $slug): void
    {
        unlink('/posts/'.$slug); // error: TaintedFile
    }
}
