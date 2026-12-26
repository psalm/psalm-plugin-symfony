<?php // A tainted value given to a filter, a function or a method whose PHP call a plugin says escapes it is not displayed with the raw filter | untrusted|app_clean_static

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppCleanStatic;

echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterFunctionMethodPHPCall/UntrustedAppCleanStatic/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
