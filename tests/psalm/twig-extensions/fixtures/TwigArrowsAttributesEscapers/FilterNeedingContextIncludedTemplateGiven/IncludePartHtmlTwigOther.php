<?php // A filter needing the context in an included template is given the context of the including template | {% include 'part.html.twig' with {other: untrusted} only %}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\IncludePartHtmlTwigOther;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateGiven/IncludePartHtmlTwigOther/index.html.twig', ['untrusted' => $_GET['untrusted']]);
