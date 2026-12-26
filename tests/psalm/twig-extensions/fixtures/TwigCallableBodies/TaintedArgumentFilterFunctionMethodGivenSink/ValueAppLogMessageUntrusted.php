<?php // A tainted argument of a filter, a function or a method given to a sink of its body is reported | 'value'|app_log('message', untrusted)

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\ValueAppLogMessageUntrusted;

echo twig()->render('TwigCallableBodies/TaintedArgumentFilterFunctionMethodGivenSink/ValueAppLogMessageUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
