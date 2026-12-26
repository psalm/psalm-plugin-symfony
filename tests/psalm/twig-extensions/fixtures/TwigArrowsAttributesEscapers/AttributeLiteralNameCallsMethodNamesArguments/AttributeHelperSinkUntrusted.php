<?php // attribute() with a literal name calls the method it names with its arguments | attribute(helper, 'sink', [untrusted])

namespace TwigArrowsAttributesEscapers\AttributeLiteralNameCallsMethodNamesArguments\AttributeHelperSinkUntrusted;

echo twig()->render('TwigArrowsAttributesEscapers/AttributeLiteralNameCallsMethodNamesArguments/AttributeHelperSinkUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
