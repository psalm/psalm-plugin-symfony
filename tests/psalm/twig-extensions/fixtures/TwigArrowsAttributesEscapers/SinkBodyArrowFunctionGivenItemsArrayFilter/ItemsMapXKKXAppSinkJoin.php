<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|map((x, k) => k ~ x|app_sink)|join

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsMapXKKXAppSinkJoin;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsMapXKKXAppSinkJoin/index.html.twig', ['items' => [$_GET['untrusted']]]);
