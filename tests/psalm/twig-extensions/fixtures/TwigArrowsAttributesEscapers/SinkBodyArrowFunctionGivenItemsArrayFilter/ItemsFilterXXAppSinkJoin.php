<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|filter(x => x|app_sink)|join

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsFilterXXAppSinkJoin;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsFilterXXAppSinkJoin/index.html.twig', ['items' => [$_GET['untrusted']]]);
