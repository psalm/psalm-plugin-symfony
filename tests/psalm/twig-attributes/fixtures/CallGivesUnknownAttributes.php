<?php // An attribute that an object has no property and no method for gives what its __call returns

namespace CallGivesUnknownAttributes;

final class Caller
{
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    public function getName(): string { return 'literal'; }
    public function __call(string $name, array $arguments): string { return $this->value; }
}

// With a second __call the analysis cannot take the only one there is, but has to go by the class of the object
final class OtherCaller
{
    public function __call(string $name, array $arguments): string { return 'literal'; }
}

$caller = new Caller();
$caller->set(untrusted());
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ caller.anythingAtAll|raw }}', ['caller' => $caller]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ caller.anythingAtAll()|raw }}', ['caller' => $caller]);

// getName() answers these, and the other class has its own __call
echo twig()->render('{{ caller.name|raw }} {{ caller.name()|raw }}', ['caller' => $caller]);
echo twig()->render('{{ caller.anythingAtAll|raw }} {{ caller.anythingAtAll()|raw }}', ['caller' => new OtherCaller()]);
