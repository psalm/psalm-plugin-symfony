<?php // A tainted argument of a filter, a function or a method given to a sink of its body is reported | app_log('value', 'message', untrusted)

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\AppLogValueMessageUntrusted;

echo twig()->render('TwigCallableBodies/TaintedArgumentFilterFunctionMethodGivenSink/AppLogValueMessageUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
