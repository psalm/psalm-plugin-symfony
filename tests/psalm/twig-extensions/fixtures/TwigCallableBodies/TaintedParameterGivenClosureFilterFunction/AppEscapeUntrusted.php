<?php // A tainted parameter given to a closure filter or function whose body escapes it is not displayed with the raw filter | app_escape(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunction\AppEscapeUntrusted;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenClosureFilterFunction/AppEscapeUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
