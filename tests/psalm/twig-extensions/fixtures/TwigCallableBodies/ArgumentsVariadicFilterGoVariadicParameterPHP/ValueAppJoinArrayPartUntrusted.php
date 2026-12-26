<?php // The arguments of a variadic filter go to the variadic parameter of its PHP callable | 'value'|app_join_array('part', untrusted)

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\ValueAppJoinArrayPartUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/ArgumentsVariadicFilterGoVariadicParameterPHP/ValueAppJoinArrayPartUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted']]);
