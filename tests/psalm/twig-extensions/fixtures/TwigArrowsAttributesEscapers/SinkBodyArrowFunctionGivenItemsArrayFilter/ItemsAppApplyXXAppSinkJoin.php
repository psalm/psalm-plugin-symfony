<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|app_apply(x => x|app_sink)|join

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsAppApplyXXAppSinkJoin;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsAppApplyXXAppSinkJoin/index.html.twig', ['items' => [$_GET['untrusted']]]);
