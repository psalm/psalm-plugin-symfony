<?php // A filter needing the context in an included template is given the context of the including template | {% extends 'part.html.twig' %}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\ExtendsPartHtmlTwig;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateGiven/ExtendsPartHtmlTwig/index.html.twig', ['untrusted' => $_GET['untrusted']]);
