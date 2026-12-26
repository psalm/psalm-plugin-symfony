<?php // Arguments that are not a string of the client

namespace ControllerArgumentTainting\ArgumentsNotStringClient;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/posts/{id}')]
    public function show(int $id, string $format = 'html'): Response
    {
        return new Response($id.$format);
    }
}
