<?php // A value that a template prints raw is tainted, an escaped one is not

namespace Printing\RawValueIsTainted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|raw }}', ['untrusted' => untrusted()]);
echo twig()->render('{{ untrusted }}', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{% autoescape false %}{{ untrusted }}{% endautoescape %}', ['untrusted' => untrusted()]);

// Twig escapes the value unless `raw` is its last filter
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|upper|raw }}', ['untrusted' => untrusted()]);
echo twig()->render('{{ untrusted|raw|upper }}', ['untrusted' => untrusted()]);

// An escaped value next to a raw one does not hide it
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|raw }}<p>{{ untrusted }}</p>', ['untrusted' => untrusted()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ first }}<p>{{ second|raw }}</p>', ['first' => untrusted(), 'second' => untrusted()]);
