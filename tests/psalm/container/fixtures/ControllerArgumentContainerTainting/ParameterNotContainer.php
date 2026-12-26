<?php // The parameter is not in the container

namespace ControllerArgumentContainerTainting\ParameterNotContainer;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/{value<%app.unknown%>}')]
    public function show(string $value): Response
    {
        return new Response($value);
    }
}
