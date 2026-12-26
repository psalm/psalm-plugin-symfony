<?php // The parameter lets HTML through

namespace ControllerArgumentContainerTainting\ParameterLetsHTMLThrough;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/{value}', requirements: ['value' => '%app.any_value%'])]
    public function show(string $value): Response
    {
        return new Response($value); // error: TaintedHtml
    }
}
