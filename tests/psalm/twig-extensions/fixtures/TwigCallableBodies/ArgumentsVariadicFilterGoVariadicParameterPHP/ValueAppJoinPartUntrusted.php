<?php // The arguments of a variadic filter go to the variadic parameter of its PHP callable | 'value'|app_join('part', untrusted)

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\ValueAppJoinPartUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/ArgumentsVariadicFilterGoVariadicParameterPHP/ValueAppJoinPartUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
