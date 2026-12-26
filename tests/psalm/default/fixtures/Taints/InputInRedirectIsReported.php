<?php // Input in the URL of a redirect is reported

namespace Taints\InputInRedirectIsReported;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

function redirect(Request $request): void
{
    $input = (string) $request->query->get('input');

    new RedirectResponse($input); // error: TaintedRedirect
    // The server is fixed, but the client still chooses the path
    new RedirectResponse('https://example.com/'.$input); // error: TaintedUrlComponent
}
