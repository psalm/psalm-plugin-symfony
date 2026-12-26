<?php // A tainted parameter given to a filter, a function or a method whose body returns it is displayed with the raw filter | app_pass(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBodyReturns\AppPassUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionMethodBodyReturns/AppPassUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
