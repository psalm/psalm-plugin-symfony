<?php // A tainted value given to a filter or a function whose body only escapes it is not reported, though its other arguments reach a sink

namespace TwigCallableBodies\TaintedValueGivenFilterFunctionBodyEscapesNot;

echo twig()->render('TwigCallableBodies/TaintedValueGivenFilterFunctionBodyEscapesNot/index.html.twig', ['untrusted' => $_GET['untrusted']]);
