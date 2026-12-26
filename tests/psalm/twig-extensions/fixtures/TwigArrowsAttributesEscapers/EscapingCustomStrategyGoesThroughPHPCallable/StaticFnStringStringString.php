<?php // Escaping with a custom strategy goes through the PHP callable of its escaper | static fn (string $string): string => $string

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\StaticFnStringStringString;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('csv', static fn (string $string): string => $string);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/EscapingCustomStrategyGoesThroughPHPCallable/StaticFnStringStringString/index.html.twig', ['untrusted' => $_GET['untrusted']]);
