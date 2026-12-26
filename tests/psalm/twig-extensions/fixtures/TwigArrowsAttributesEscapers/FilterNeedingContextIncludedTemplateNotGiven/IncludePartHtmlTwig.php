<?php // A filter needing the context in an included template is not given the context of the including template with only | {% include 'part.html.twig' only %}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateNotGiven\IncludePartHtmlTwig;

echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateNotGiven/IncludePartHtmlTwig/index.html.twig', ['untrusted' => $_GET['untrusted']]);
