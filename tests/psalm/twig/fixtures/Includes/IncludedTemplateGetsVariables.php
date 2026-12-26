<?php // An included template prints the variables of the template that includes it, and those it is given

namespace Includes\IncludedTemplateGetsVariables;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" %}', ['untrusted' => untrusted()], ['part' => '{{ untrusted|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ include("part") }}', ['untrusted' => untrusted()], ['part' => '{{ untrusted|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" %}', ['untrusted' => untrusted()], ['part' => '{% include "subpart" %}', 'subpart' => '{{ untrusted|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" %}', ['untrusted' => untrusted()], ['part' => '{% set untrusted = untrusted|default("literal") %}{{ untrusted|raw }}']);

// `with` gives more variables
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% include "part" with {value: untrusted} %}', ['untrusted' => untrusted()], ['part' => '{{ value|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% set variables = {value: untrusted} %}{% include "part" with variables %}', ['untrusted' => untrusted()], ['part' => '{{ value|raw }}']);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% embed "part" with {value: untrusted} %}{% endembed %}', ['untrusted' => untrusted()], ['part' => '{{ value|raw }}']);

// `only` hides the variables of the including template
echo twig()->render('{% include "part" with {value: "safe"} only %}', ['untrusted' => untrusted()], ['part' => '{{ value|raw }} {{ untrusted|raw }}']);
echo twig()->render('{% embed "part" with {value: "literal"} only %}{% endembed %}', ['untrusted' => untrusted()], ['part' => '{{ value|raw }} {{ untrusted|raw }}']);
