<?php // A filter needing the context in an included template is not given the context of the including template with only | {% include 'part.html.twig' with {other: 'a'} only %}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateNotGiven\IncludePartHtmlTwigOther;

echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateNotGiven/IncludePartHtmlTwigOther/index.html.twig', ['untrusted' => $_GET['untrusted']]);
