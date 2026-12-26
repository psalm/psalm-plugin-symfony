<?php // The client chooses where a RedirectResponse sends it

namespace RedirectSessionCookie\ClientChoosesWhereRedirectResponseSends;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

final class MyController
{
    public function __invoke(Request $request): RedirectResponse
    {
        return new RedirectResponse((string) $request->query->get('next')); // error: TaintedRedirect
    }
}
