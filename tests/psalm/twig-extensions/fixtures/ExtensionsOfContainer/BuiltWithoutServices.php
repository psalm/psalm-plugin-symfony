<?php // The analysis has no services to give an extension, so it calls its constructor without them, or not at all

namespace ExtensionsOfContainer\BuiltWithoutServices;

// support/ExtensionsOfContainer/BuiltWithoutServices.php declares the extensions
$untrusted = ['untrusted' => untrusted()];

// Psalm reports a template with an unknown filter, so these are known
echo twig()->render('{{ untrusted|escape_of_simple_extension|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape_by_constructor|raw }}', $untrusted);
echo twig()->render('{{ untrusted|escape_without_constructor|raw }}', $untrusted);

// The last extension works in neither way: it is left out, and the templates are still analyzed
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('{{ untrusted|raw }}', $untrusted);
