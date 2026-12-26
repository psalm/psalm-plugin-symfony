<?php // A tainted value given to a filter, a function or a method whose PHP call a plugin says escapes it is not displayed with the raw filter | untrusted|app_clean_function

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanFunction;

echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterFunctionMethodPHPCall/UntrustedAppCleanFunction/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
