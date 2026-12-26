<?php // The client chooses the path of a RedirectResponse to a fixed server

namespace RedirectSessionCookie\ClientChoosesPathRedirectResponseFixedServer;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

final class MyController
{
    public function __invoke(Request $request): RedirectResponse
    {
        // error: TaintedUrlComponent
        return new RedirectResponse('https://example.com/' . (string) $request->query->get('page'));
    }
}
