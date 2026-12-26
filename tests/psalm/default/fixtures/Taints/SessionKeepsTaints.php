<?php // Input stored in the session is tainted when it is read back

namespace Taints\SessionKeepsTaints;

use Symfony\Component\HttpFoundation\Request;

final class LoginController
{
    // Storing input is fine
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
