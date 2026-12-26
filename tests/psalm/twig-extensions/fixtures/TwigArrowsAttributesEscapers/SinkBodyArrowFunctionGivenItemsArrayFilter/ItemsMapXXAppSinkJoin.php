<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|map(x => x|app_sink)|join

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsMapXXAppSinkJoin;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsMapXXAppSinkJoin/index.html.twig', ['items' => [$_GET['untrusted']]]);
