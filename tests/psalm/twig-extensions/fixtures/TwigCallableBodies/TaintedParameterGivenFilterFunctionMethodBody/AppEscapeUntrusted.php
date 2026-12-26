<?php // A tainted parameter given to a filter, a function or a method whose body escapes it without saying so is not displayed with the raw filter | app_escape(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBody\AppEscapeUntrusted;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionMethodBody/AppEscapeUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
