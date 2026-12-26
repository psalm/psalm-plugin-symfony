<?php // A tainted parameter given to a filter, a function or a method whose body escapes it without saying so is not displayed with the raw filter | helper.helperEscape(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBody\HelperHelperEscapeUntrusted;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionMethodBody/HelperHelperEscapeUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
