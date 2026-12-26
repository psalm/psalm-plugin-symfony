<?php // A tainted value given to a filter, a function or a method whose PHP call a plugin says escapes it is not displayed with the raw filter | helper.cleanHelper(untrusted)

namespace TwigTaintHandlers\TaintedValueGivenFilterFunctionMethodPHPCall\HelperCleanHelperUntrusted;

echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterFunctionMethodPHPCall/HelperCleanHelperUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
