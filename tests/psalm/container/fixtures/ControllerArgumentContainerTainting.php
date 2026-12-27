<?php // A parameter of the container can be the requirement of a route parameter

namespace ControllerArgumentContainerTainting;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MyController
{
    #[Route('/{any}', requirements: ['any' => '%app.any_value%'])]
    public function letsHtmlThrough(string $any): Response
    {
        return new Response($any); // error: TaintedHtml
    }

    #[Route('/{_locale<%app.supported_locales%>}')]
    public function letsNoHtmlThrough(string $_locale): Response
    {
        return new Response($_locale);
    }

    // The container does not have it: what it lets through is not known, and is not reported
    #[Route('/{unknown<%app.unknown%>}')]
    public function isMissing(string $unknown): Response
    {
        return new Response($unknown);
    }
}
