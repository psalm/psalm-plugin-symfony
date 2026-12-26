<?php // The initial value of reduce is given to the first parameter of the arrow function

namespace TwigArrowsAttributesEscapers\InitialValueReduceGivenFirstParameterArrow;

echo twig()->render('TwigArrowsAttributesEscapers/InitialValueReduceGivenFirstParameterArrow/index.html.twig', ['items' => ['a'], 'untrusted' => $_GET['untrusted']]);
