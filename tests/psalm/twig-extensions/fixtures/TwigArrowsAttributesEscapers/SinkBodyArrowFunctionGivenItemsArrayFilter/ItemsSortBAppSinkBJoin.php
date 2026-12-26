<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|sort((a, b) => (a|app_sink) == b)|join

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsSortBAppSinkBJoin;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsSortBAppSinkBJoin/index.html.twig', ['items' => [$_GET['untrusted']]]);
