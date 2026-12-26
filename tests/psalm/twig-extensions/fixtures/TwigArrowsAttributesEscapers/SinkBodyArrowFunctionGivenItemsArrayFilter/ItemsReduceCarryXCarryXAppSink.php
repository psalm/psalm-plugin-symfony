<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|reduce((carry, x) => carry ~ x|app_sink, '')

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsReduceCarryXCarryXAppSink;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsReduceCarryXCarryXAppSink/index.html.twig', ['items' => [$_GET['untrusted']]]);
