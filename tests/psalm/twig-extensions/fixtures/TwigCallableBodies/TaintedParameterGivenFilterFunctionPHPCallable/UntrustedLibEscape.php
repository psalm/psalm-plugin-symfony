<?php // A tainted parameter given to a filter or a function whose PHP callable is not analyzed is not displayed with the raw filter if the callable says it escapes it | untrusted|lib_escape

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\UntrustedLibEscape;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionPHPCallable/UntrustedLibEscape/index.html.twig', ['untrusted' => $_GET['untrusted']]);
