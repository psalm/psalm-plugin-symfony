<?php // A tainted parameter given to a filter, a function or a method whose body returns it is displayed with the raw filter | untrusted|app_pass

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionMethodBodyReturns\UntrustedAppPass;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionMethodBodyReturns/UntrustedAppPass/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
