<?php // The result of a render call is tainted by the parameters of this call

namespace Rendering\RenderResultIsTainted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|raw }}', ['untrusted' => untrusted()]);
// Nothing prints the result
twig()->render('{{ untrusted|raw }}', ['untrusted' => untrusted()]);
// The parameter of the same name of the other calls is another value
echo twig()->render('{{ untrusted|raw }}', ['untrusted' => strtoupper('literal')]);

// The parameters are optional
echo twig()->render('Nothing.');
