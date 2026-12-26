<?php // A tainted value given to a filter, a function or a method whose PHP call a plugin says escapes it is not displayed with the raw filter | untrusted|app_htmlspecialchars

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\UntrustedAppHtmlspecialchars;

echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterFunctionMethodPHPCall/UntrustedAppHtmlspecialchars/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
