<?php // Escaping with a custom strategy goes through the PHP callable of its escaper | App\Escaper::passThrough(...)

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyGoesThroughPHPCallable\AppEscaperPassThrough2;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('csv', Escaper::passThrough61(...));
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/EscapingCustomStrategyGoesThroughPHPCallable/AppEscaperPassThrough2/index.html.twig', ['untrusted' => $_GET['untrusted']]);
