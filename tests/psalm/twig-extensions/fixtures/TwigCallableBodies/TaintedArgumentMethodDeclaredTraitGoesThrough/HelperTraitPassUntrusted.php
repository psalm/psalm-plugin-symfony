<?php // A tainted argument of a method declared by a trait goes through its body, analyzed as one of the class using it | helper.traitPass(untrusted)

namespace TwigCallableBodies\TaintedArgumentMethodDeclaredTraitGoesThrough\HelperTraitPassUntrusted;

// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigCallableBodies/TaintedArgumentMethodDeclaredTraitGoesThrough/HelperTraitPassUntrusted/index.html.twig', ['untrusted' => $_GET['untrusted'], 'helper' => new Helper()]);
