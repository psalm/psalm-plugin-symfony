<?php // The parameter lets no HTML through

namespace ControllerArgumentContainerTainting\ParameterLetsNoHTMLThrough;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/{_locale<%app.supported_locales%>}')]
    public function show(string $_locale): Response
    {
        return new Response($_locale);
    }
}
