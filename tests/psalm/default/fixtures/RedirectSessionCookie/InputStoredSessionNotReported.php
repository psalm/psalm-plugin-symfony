<?php // Input stored in the session is not reported

namespace RedirectSessionCookie\InputStoredSessionNotReported;

use Symfony\Component\HttpFoundation\Request;

final class MyController
{
    public function __invoke(Request $request): void
    {
        $request->getSession()->set('role', (string) $request->query->get('role'));
    }
}
