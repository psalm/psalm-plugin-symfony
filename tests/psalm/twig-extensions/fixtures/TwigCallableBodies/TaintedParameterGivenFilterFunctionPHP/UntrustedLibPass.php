<?php // A tainted parameter given to a filter or a function whose PHP callable is not analyzed is displayed with the raw filter | untrusted|lib_pass

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHP\UntrustedLibPass;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionPHP/UntrustedLibPass/index.html.twig', ['untrusted' => $_GET['untrusted']]);
