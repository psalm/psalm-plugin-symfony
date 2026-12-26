<?php // A filter, a function or a method whose PHP callable escapes what it is given under a condition on its literal arguments escapes it if they meet it | app_encode(untrusted)

namespace TwigCallableBodies\FilterFunctionMethodPHPCallableEscapesWhat\AppEncodeUntrusted;

echo twig()->render('TwigCallableBodies/FilterFunctionMethodPHPCallableEscapesWhat/AppEncodeUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'strategy' => $_GET['strategy'], 'helper' => new Helper()]);
