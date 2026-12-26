<?php // A filter, a function or a method whose PHP callable escapes what it is given under a condition on its arguments does not escape it if they do not meet it, or are not literals | untrusted|app_encode(strategy)

namespace TwigCallableBodies\FilterFunctionMethodPHPCallableEscapesWhatGiven\UntrustedAppEncodeStrategy;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/FilterFunctionMethodPHPCallableEscapesWhatGiven/UntrustedAppEncodeStrategy/index.html.twig', ['untrusted' => $_GET['untrusted'], 'strategy' => $_GET['strategy'], 'helper' => new Helper()]);
