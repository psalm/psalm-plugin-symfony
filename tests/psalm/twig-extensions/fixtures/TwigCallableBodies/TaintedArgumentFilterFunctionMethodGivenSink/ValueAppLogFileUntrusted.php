<?php // A tainted argument of a filter, a function or a method given to a sink of its body is reported | 'value'|app_log(file = untrusted)

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\ValueAppLogFileUntrusted;

echo twig()->render('TwigCallableBodies/TaintedArgumentFilterFunctionMethodGivenSink/ValueAppLogFileUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
