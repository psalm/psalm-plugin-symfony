<?php // The arguments of a filter or a function needing the charset, the environment or the context go to the parameters following those Twig gives first, and the value it is given, which return them | app_environment('value', untrusted)

namespace TwigCallableBodies\ArgumentsFilterFunctionNeedingCharset\AppEnvironmentValueUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/ArgumentsFilterFunctionNeedingCharset/AppEnvironmentValueUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
