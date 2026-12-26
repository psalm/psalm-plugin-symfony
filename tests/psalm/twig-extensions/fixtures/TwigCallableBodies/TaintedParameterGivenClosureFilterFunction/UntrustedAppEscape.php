<?php // A tainted parameter given to a closure filter or function whose body escapes it is not displayed with the raw filter | untrusted|app_escape

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunction\UntrustedAppEscape;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenClosureFilterFunction/UntrustedAppEscape/index.html.twig', ['untrusted' => $_GET['untrusted']]);
