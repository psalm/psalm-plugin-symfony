<?php // A tainted parameter given to a filter or a function whose PHP callable is not analyzed is not displayed with the raw filter if the callable says it escapes it | lib_escape(untrusted)

namespace TwigCallableBodies\TaintedParameterGivenFilterFunctionPHPCallable\LibEscapeUntrusted;

echo twig()->render('TwigCallableBodies/TaintedParameterGivenFilterFunctionPHPCallable/LibEscapeUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
