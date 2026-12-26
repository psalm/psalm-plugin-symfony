<?php // A tainted argument of a filter, a function or a method given to a sink of its body is reported | app_log('value', file = untrusted)

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\AppLogValueFileUntrusted;

echo twig()->render('TwigCallableBodies/TaintedArgumentFilterFunctionMethodGivenSink/AppLogValueFileUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
