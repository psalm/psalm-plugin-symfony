<?php // A tainted parameter given to a filter, a function or a method whose body returns it is displayed with the raw filter | helper.helperPass(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBodyReturns\HelperHelperPassUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionMethodBodyReturns/HelperHelperPassUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
