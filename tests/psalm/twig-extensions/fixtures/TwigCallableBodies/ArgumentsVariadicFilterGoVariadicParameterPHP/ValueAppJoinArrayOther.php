<?php // The arguments of a variadic filter go to the variadic parameter of its PHP callable | 'value'|app_join_array(other = untrusted)

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\ValueAppJoinArrayOther;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/ArgumentsVariadicFilterGoVariadicParameterPHP/ValueAppJoinArrayOther/index.html.twig', ['untrusted' => $_GET['untrusted']]);
