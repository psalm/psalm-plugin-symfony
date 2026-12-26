<?php // attribute() with a literal name calls the method it names with its arguments | attribute(helper, 'passThrough', [untrusted])|raw

namespace TwigArrowsAttributesEscapers\AttributeLiteralNameCallsMethodNamesArguments\AttributeHelperPassThrough;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/AttributeLiteralNameCallsMethodNamesArguments/AttributeHelperPassThrough/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
