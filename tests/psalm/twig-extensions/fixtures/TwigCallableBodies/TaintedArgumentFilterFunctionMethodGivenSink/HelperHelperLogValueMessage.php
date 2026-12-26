<?php // A tainted argument of a filter, a function or a method given to a sink of its body is reported | helper.helperLog('value', 'message', untrusted)

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\HelperHelperLogValueMessage;

echo twig()->render('TwigCallableBodies/TaintedArgumentFilterFunctionMethodGivenSink/HelperHelperLogValueMessage/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
