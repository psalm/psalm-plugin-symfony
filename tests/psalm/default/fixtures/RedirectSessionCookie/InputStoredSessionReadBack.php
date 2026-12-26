<?php // Input stored in the session is read back

namespace RedirectSessionCookie\InputStoredSessionReadBack;

use Symfony\Component\HttpFoundation\Request;

final class MyController
{
    public function login(Request $request): void
    {
        $request->getSession()->set('role', (string) $request->query->get('role'));
        $request->getSession()->set('page', 1);
    }

    public function show(Request $request): void
    {
        echo (string) $request->getSession()->get('role'); // error: TaintedHtml, TaintedTextWithQuotes
        echo (string) $request->getSession()->get('page');
    }
}
