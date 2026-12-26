<?php // A tainted value given to a filter or a method whose PHP call no plugin escapes is displayed with the raw filter | untrusted|app_library

namespace TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\UntrustedAppLibrary;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterMethodPHPCallNoPlugin/UntrustedAppLibrary/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
