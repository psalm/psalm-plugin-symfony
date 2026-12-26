<?php // A method of an interface returns nothing of the many implementations of another one | Clean | Other

namespace TwigMagicAttributes\MethodInterfaceReturnsNothingMany\CleanOther;

interface Twenty { public function title(): string; }
interface Nine extends Twenty {}
interface Eight extends Nine {}
interface Clean { public function title(): string; }
final class Page1 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page2 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page3 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page4 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page5 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page6 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page7 implements Eight { #[\Override] public function title(): string { return 'literal'; } }
final class Page8 implements Eight { #[\Override] public function title(): string { return untrusted(); } }
final class Page9 implements Nine { #[\Override] public function title(): string { return 'literal'; } }
final class Page10 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page11 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page12 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page13 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page14 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page15 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page16 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page17 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page18 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page19 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Page20 implements Twenty { #[\Override] public function title(): string { return 'literal'; } }
final class Other implements Clean { #[\Override] public function title(): string { return 'literal'; } }

function show(Clean $page): void
{
    echo twig()->render('TwigMagicAttributes/MethodInterfaceReturnsNothingMany/CleanOther/index.html.twig', ['page' => $page]);
}

show(new Other());
