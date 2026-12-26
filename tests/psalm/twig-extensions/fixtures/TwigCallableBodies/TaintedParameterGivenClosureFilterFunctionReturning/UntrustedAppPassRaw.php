<?php // A tainted parameter given to a closure filter or function returning or outputting it is reported | untrusted|app_pass|raw

namespace TwigCallableBodies\TaintedParameterGivenClosureFilterFunctionReturning\UntrustedAppPassRaw;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedParameterGivenClosureFilterFunctionReturning/UntrustedAppPassRaw/index.html.twig', ['untrusted' => $_GET['untrusted']]);
