<?php // A tainted variable of the template read from its context by a filter needing it is displayed with the raw filter

namespace TwigCallableBodies\TaintedVariableTemplateReadContextFilter;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedVariableTemplateReadContextFilter/index.html.twig', ['untrusted' => $_GET['untrusted']]);
