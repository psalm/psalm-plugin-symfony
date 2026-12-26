<?php // The arguments of a filter or a function needing the charset, the environment or the context go to the parameters following those Twig gives first, and the value it is given, which return them | app_environment(suffix = untrusted, value = 'value')

namespace TwigCallableBodies\ArgumentsFilterFunctionNeedingCharset\AppEnvironmentSuffixUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/ArgumentsFilterFunctionNeedingCharset/AppEnvironmentSuffixUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
