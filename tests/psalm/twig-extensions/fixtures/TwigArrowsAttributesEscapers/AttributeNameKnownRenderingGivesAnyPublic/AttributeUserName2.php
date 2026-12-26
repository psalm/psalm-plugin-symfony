<?php // attribute() with a name only known when rendering gives any public property or method of the object | attribute(user, 'name')

namespace TwigArrowsAttributesEscapers\AttributeNameKnownRenderingGivesAnyPublic\AttributeUserName2;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrowsAttributesEscapers/AttributeNameKnownRenderingGivesAnyPublic/AttributeUserName2/index.html.twig', ['user' => new User(\is_string($_GET['untrusted']) ? $_GET['untrusted'] : ''), 'name' => \is_string($_GET['name']) ? $_GET['name'] : 'name']);
