<?php // A filter, a function or a method whose PHP callable escapes what it is given under a condition on its arguments does not escape it if they do not meet it, or are not literals | app_encode(untrusted, strategy)

namespace TwigCallableBodies\FilterFunctionMethodPHPCallableEscapesWhatGiven\AppEncodeUntrustedStrategy;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/FilterFunctionMethodPHPCallableEscapesWhatGiven/AppEncodeUntrustedStrategy/index.html.twig', ['untrusted' => $_GET['untrusted'], 'strategy' => $_GET['strategy'], 'helper' => new Helper()]);
