<?php // A tainted parameter given to a filter, a function or a method whose body escapes it without saying so is not displayed with the raw filter | untrusted|app_escape

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBody\UntrustedAppEscape;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionMethodBody/UntrustedAppEscape/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
