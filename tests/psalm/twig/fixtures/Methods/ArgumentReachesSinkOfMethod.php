<?php // An argument that a template gives a method reaches the sinks of the method, even if the template escapes the result

namespace Methods\ArgumentReachesSinkOfMethod;

final class Runner
{
    /** @psalm-taint-sink shell $command */
    public function launchJob(string $command): string // error: TaintedShell
    {
        return '' === $command ? '' : 'ran';
    }
}

echo twig()->render('{{ runner.launchJob(text) }}', ['runner' => new Runner(), 'text' => untrusted()]);
