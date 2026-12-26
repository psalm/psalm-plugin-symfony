<?php // A tainted value given to a filter, a function or a method whose PHP call a plugin says escapes it is not displayed with the raw filter | app_clean(untrusted)

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\AppCleanUntrusted;

echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterFunctionMethodPHPCall/AppCleanUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
