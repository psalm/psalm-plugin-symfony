<?php // A filter needing the context in an included template is given the context of the including template | {% set local = untrusted %}{% include 'part.html.twig' %}

namespace TwigArrowsAttributesEscapers\FilterNeedingContextIncludedTemplateGiven\SetLocalUntrustedIncludePart;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/FilterNeedingContextIncludedTemplateGiven/SetLocalUntrustedIncludePart/index.html.twig', ['untrusted' => $_GET['untrusted']]);
