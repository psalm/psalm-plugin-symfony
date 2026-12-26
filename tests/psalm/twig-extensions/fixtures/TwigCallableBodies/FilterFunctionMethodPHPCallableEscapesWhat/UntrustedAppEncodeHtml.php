<?php // A filter, a function or a method whose PHP callable escapes what it is given under a condition on its literal arguments escapes it if they meet it | untrusted|app_encode('html')

namespace TwigCallableBodies\FilterFunctionMethodPHPCallableEscapesWhat\UntrustedAppEncodeHtml;

echo twig()->render('TwigCallableBodies/FilterFunctionMethodPHPCallableEscapesWhat/UntrustedAppEncodeHtml/index.html.twig', ['untrusted' => $_GET['untrusted'], 'strategy' => $_GET['strategy'], 'helper' => new Helper()]);
