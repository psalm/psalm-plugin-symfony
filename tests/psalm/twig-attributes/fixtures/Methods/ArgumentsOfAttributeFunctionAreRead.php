<?php // The arguments that attribute() gives a method can be an attribute of another object

namespace Methods\ArgumentsOfAttributeFunctionAreRead;

final class Holder
{
    /** @return list<string> */
    public function getArgs(): array { return [untrusted()]; }
}

final class Echoer
{
    public function run(string $value): string { return $value; }
}

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ attribute(echoer, "run", holder.args)|raw }}', ['echoer' => new Echoer(), 'holder' => new Holder()]);
