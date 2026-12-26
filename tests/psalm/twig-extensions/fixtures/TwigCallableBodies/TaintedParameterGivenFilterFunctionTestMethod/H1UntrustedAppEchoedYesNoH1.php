<?php // A tainted parameter given to a filter, a function, a test or a method whose body outputs it is reported, though the call is not displayed | <h1>{{ untrusted is app_echoed ? 'yes' : 'no' }}</h1>

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\H1UntrustedAppEchoedYesNoH1;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionTestMethod/H1UntrustedAppEchoedYesNoH1/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
