<?php // A tainted argument of a method declared by a trait goes through its body, analyzed as one of the class using it | helper.traitEcho(untrusted)

namespace TwigCallableBodies\TaintedArgumentMethodDeclaredTraitGoesThrough\HelperTraitEchoUntrusted;

echo twig()->render('TwigCallableBodies/TaintedArgumentMethodDeclaredTraitGoesThrough/HelperTraitEchoUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
