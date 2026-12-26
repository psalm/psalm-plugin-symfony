<?php // The calls of a filter whose PHP callable is specialized to its calls give each call what it is given only, on one line too

namespace TwigCallableBodies\CallsFilterPHPCallableSpecializedCallsGiveEach;

echo twig()->render('TwigCallableBodies/CallsFilterPHPCallableSpecializedCallsGiveEach/index.html.twig', ['untrusted' => $_GET['untrusted'], 'trusted' => 'trusted']);
