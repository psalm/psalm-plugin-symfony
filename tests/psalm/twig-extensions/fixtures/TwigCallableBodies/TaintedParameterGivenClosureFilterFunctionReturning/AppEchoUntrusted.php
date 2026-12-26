<?php // A tainted parameter given to a closure filter or function returning or outputting it is reported | app_echo(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunctionReturning\AppEchoUntrusted;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenClosureFilterFunctionReturning/AppEchoUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
