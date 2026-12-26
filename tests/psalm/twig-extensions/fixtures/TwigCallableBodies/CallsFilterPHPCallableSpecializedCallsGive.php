<?php // The calls of a filter whose PHP callable is specialized to its calls give each call what it is given only

namespace TwigCallableBodies\CallsFilterPHPCallableSpecializedCallsGive;

echo twig()->render('TwigCallableBodies/CallsFilterPHPCallableSpecializedCallsGive/index.html.twig', ['untrusted' => $_GET['untrusted'], 'trusted' => 'trusted']);
