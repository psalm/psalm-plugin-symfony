<?php // A method that a template calls and no class has gives what it is given

namespace TemplateMethodOfNoClassKeepsTaints;

// Not beside other fixtures: the __call of any class would answer the call
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ price.unknownMethod(untrusted)|raw }}', ['price' => new \stdClass(), 'untrusted' => untrusted()]);
