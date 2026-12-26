<?php // Escaping with a strategy whose escaper the analysis can't find removes nothing | e(strategy)

namespace TwigArrowsAttributesEscapers\EscapingStrategyEscaperAnalysisCantFind\EStrategy;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('safe', static fn (string $string): string => htmlspecialchars($string, ENT_QUOTES));
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/EscapingStrategyEscaperAnalysisCantFind/EStrategy/index.html.twig', ['untrusted' => $_GET['untrusted'], 'strategy' => 'safe']);
