<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items has some x => x|app_sink

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsSomeXXAppSink;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsSomeXXAppSink/index.html.twig', ['items' => [$_GET['untrusted']]]);
