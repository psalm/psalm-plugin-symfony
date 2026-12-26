<?php // A tainted value given to a filter or a method whose PHP call no plugin escapes is displayed with the raw filter | untrusted|json_encode

namespace TwigTaintHandlers\TaintedValueGivenFilterMethodPHPCallNoPlugin\UntrustedJsonEncode;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigTaintHandlers/TaintedValueGivenFilterMethodPHPCallNoPlugin/UntrustedJsonEncode/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
