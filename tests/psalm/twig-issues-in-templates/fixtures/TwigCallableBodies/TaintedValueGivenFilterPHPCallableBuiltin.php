<?php // A tainted value given to a filter whose PHP callable is a builtin without a stub reaches its sinks

namespace TwigCallableBodies\TaintedValueGivenFilterPHPCallableBuiltin;

echo twig()->render('TwigCallableBodies/TaintedValueGivenFilterPHPCallableBuiltin/index.html.twig', ['untrusted' => $_GET['untrusted']]);
