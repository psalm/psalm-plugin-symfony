<?php // A filter needing the context in an included template is given the context of the including template | {{ include('part.html.twig') }}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\IncludePartHtmlTwig2;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateGiven/IncludePartHtmlTwig2/index.html.twig', ['untrusted' => $_GET['untrusted']]);
