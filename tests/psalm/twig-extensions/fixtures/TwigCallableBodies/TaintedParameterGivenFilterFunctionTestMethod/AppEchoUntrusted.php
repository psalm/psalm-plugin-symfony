<?php // A tainted parameter given to a filter, a function, a test or a method whose body outputs it is reported, though the call is not displayed | {% do app_echo(untrusted) %}

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\AppEchoUntrusted;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionTestMethod/AppEchoUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
