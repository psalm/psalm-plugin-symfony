<?php // Escaping with a strategy whose escaper the analysis can't find removes nothing | e('unknown')

namespace TwigArrowsAttributesEscapers\EscapingStrategyEscaperAnalysisCantFind\EUnknown;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('safe', static fn (string $string): string => htmlspecialchars($string, ENT_QUOTES));
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/EscapingStrategyEscaperAnalysisCantFind/EUnknown/index.html.twig', ['untrusted' => $_GET['untrusted'], 'strategy' => 'safe']);
