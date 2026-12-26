<?php // A filter needing the context in an included template is given the context of the including template | {{ include('part.html.twig', {other: untrusted}, with_context = false) }}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\IncludePartHtmlTwigOtherUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateGiven/IncludePartHtmlTwigOtherUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
