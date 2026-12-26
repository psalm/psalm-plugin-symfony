<?php // A tainted argument of a method declared by a trait whose body escapes it is not displayed with the raw filter

namespace TwigCallableBodies\TaintedArgumentMethodDeclaredTraitBodyEscapes;

echo twig()->render('TwigCallableBodies/TaintedArgumentMethodDeclaredTraitBodyEscapes/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
