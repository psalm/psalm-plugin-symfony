<?php // attribute() with a literal name does not give what the method it names escapes

namespace TwigArrowsAttributesEscapers\AttributeLiteralNameNotGiveWhatMethodNames;

echo twig()->render('TwigArrowsAttributesEscapers/AttributeLiteralNameNotGiveWhatMethodNames/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
