<?php // A tainted parameter given to a sink of a method called in an escaped print is reported

namespace TwigTaintingWithAnalyzer\TaintedParameterGivenSinkMethodCalledEscaped;

/**
 * @psalm-api
 * @psalm-pure
 */
final class Runner
{
    /**
     * @psalm-pure
     * @psalm-taint-sink shell $command
     */
    public function launchJob(string $command): string // error: TaintedShell
    {
        return '' === $command ? '' : 'ran';
    }
}

echo twig()->render('TwigTaintingWithAnalyzer/TaintedParameterGivenSinkMethodCalledEscaped/index.html.twig', ['runner' => new Runner(), 'untrusted' => (is_string($_GET['untrusted']) ? $_GET['untrusted'] : '')]);
