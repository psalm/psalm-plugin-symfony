<?php // A container parameter is the requirement of a route parameter, without a container | '/{_locale}', requirements: ['_locale' => '%app.supported_locales%']

namespace ControllerArgumentTainting\ContainerParameterRequirementRouteParameter\LocaleRequirementsLocaleApp;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PostController
{
    #[Route('/{_locale}', requirements: ['_locale' => '%app.supported_locales%'])]
    public function show(string $_locale): Response
    {
        return new Response($_locale);
    }
}
