<?php // A tainted parameter given to a filter or a function whose PHP callable is not analyzed is displayed with the raw filter | lib_pass(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHP\LibPassUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionPHP/LibPassUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
