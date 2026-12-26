<?php // The arguments of a variadic filter go to the variadic parameter of its PHP callable | untrusted|app_first('part')

namespace TwigCallableBodies\ArgumentsVariadicFilterGoVariadicParameterPHP\UntrustedAppFirstPart;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/ArgumentsVariadicFilterGoVariadicParameterPHP/UntrustedAppFirstPart/index.html.twig', ['untrusted' => $_GET['untrusted']]);
