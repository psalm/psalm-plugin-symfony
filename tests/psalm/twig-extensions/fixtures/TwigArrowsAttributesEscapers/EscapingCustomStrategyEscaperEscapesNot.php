<?php // Escaping with a custom strategy whose escaper escapes is not reported

namespace TwigArrowsAttributesEscapers\EscapingCustomStrategyEscaperEscapesNot;

use Twig\Runtime\EscaperRuntime;

twig()->getRuntime(EscaperRuntime::class)->setEscaper('safe', static fn (string $string): string => htmlspecialchars($string, ENT_QUOTES));
echo twig()->render('TwigArrowsAttributesEscapers/EscapingCustomStrategyEscaperEscapesNot/index.html.twig', ['untrusted' => $_GET['untrusted']]);
