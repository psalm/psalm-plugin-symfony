<?php // A filter needing the context in an included template is not given the context of the including template with only | {{ include('part.html.twig', with_context = false) }}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateNotGiven\IncludePartHtmlTwigContext;

echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateNotGiven/IncludePartHtmlTwigContext/index.html.twig', ['untrusted' => $_GET['untrusted']]);
