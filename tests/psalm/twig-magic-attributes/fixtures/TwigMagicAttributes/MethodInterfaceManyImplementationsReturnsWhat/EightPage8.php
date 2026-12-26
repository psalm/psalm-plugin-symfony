<?php // A method of an interface with many implementations returns what each of them returns | Eight | Page8

namespace TwigMagicAttributes\MethodInterfaceManyImplementationsReturnsWhat\EightPage8;

interface Twenty { public function title(): string; }
interface Nine extends Twenty {}
interface Eight extends Nine {}
final class Page8 implements Eight { #[\Override] public function title(): string { return untrusted(); } }

function show(Eight $page): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('TwigMagicAttributes/MethodInterfaceManyImplementationsReturnsWhat/EightPage8/index.html.twig', ['page' => $page]);
}

show(new Page8());
