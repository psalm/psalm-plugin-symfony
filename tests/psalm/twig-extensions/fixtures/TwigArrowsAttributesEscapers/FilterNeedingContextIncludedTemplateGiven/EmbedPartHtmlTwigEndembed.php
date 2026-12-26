<?php // A filter needing the context in an included template is given the context of the including template | {% embed 'part.html.twig' %}{% endembed %}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\EmbedPartHtmlTwigEndembed;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateGiven/EmbedPartHtmlTwigEndembed/index.html.twig', ['untrusted' => $_GET['untrusted']]);
