<?php // A tainted parameter given to a filter, a function, a test or a method whose body outputs it is reported, though the call is not displayed | {% if untrusted is app_echoed %}<h1>Shown</h1>{% endif %}

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionTestMethod\IfUntrustedAppEchoedH1ShownH1;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionTestMethod/IfUntrustedAppEchoedH1ShownH1/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
