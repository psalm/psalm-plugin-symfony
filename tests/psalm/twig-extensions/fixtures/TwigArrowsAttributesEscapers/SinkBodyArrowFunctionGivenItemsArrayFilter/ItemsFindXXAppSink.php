<?php // A sink in the body of an arrow function is given the items of the array the filter calls it with | items|find(x => x|app_sink)

namespace TwigArrowsAttributesEscapers\SinkBodyArrowFunctionGivenItemsArrayFilter\ItemsFindXXAppSink;

echo twig()->render('TwigArrowsAttributesEscapers/SinkBodyArrowFunctionGivenItemsArrayFilter/ItemsFindXXAppSink/index.html.twig', ['items' => [$_GET['untrusted']]]);
