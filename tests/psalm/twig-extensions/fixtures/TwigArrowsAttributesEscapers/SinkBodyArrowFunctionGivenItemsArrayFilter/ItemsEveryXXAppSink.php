<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items has every x => x|app_sink

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsEveryXXAppSink;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsEveryXXAppSink/index.html.twig', ['items' => [$_GET['untrusted']]]);
