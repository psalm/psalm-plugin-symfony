<?php // The client chooses a header through the constructor of a response | new RedirectResponse('/dashboard', 302, $headers)

namespace HeaderTainting\ClientChoosesHeaderThroughConstructorResponse\NewRedirectResponseDashboard;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExportController
{
    public function __invoke(Request $request): Response
    {
        $headers = ['Content-Type' => (string) $request->query->get('type')];

        return new RedirectResponse('/dashboard', 302, $headers); // error: TaintedHeader
    }
}
