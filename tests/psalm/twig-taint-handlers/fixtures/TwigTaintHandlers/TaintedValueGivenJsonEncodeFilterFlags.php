<?php // A tainted value given to the json_encode filter with the flags escaping tags and ampersands has no html, as Psalm's handler of json_encode() says

namespace TwigTaintHandlers\TaintedValueGivenJsonEncodeFilterFlags;

// error: TaintedTextWithQuotes
echo twig()->render('TwigTaintHandlers/TaintedValueGivenJsonEncodeFilterFlags/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
