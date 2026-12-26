<?php // The calls of a filter whose PHP callable isn't specialized to its calls all give what one of them is given

namespace TwigCallableBodies\CallsFilterPHPCallableIsntSpecializedCallsAll;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/CallsFilterPHPCallableIsntSpecializedCallsAll/index.html.twig', ['untrusted' => $_GET['untrusted'], 'trusted' => 'trusted']);
