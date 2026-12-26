<?php // A method of an interface returns what any of its implementations returns, however many there are

namespace Methods\InterfaceMethodReturnsWhatImplementationsReturn;

// The returns of 8 or more implementations go through one node that all calls share (ObjectAttributes::MAX_CALLED_METHODS)
interface TwentyPages { public function title(): string; }
interface NinePages extends TwentyPages {}
interface EightPages extends NinePages {}
interface SevenPages extends EightPages {}

final class Page1 implements SevenPages { public function title(): string { return 'literal'; } }
final class Page2 implements SevenPages { public function title(): string { return 'literal'; } }
final class Page3 implements SevenPages { public function title(): string { return 'literal'; } }
final class Page4 implements SevenPages { public function title(): string { return 'literal'; } }
final class Page5 implements SevenPages { public function title(): string { return 'literal'; } }
final class Page6 implements SevenPages { public function title(): string { return 'literal'; } }
final class Page7 implements SevenPages { public function title(): string { return untrusted(); } }
final class Page8 implements EightPages { public function title(): string { return 'literal'; } }
final class Page9 implements NinePages { public function title(): string { return 'literal'; } }
final class Page10 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page11 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page12 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page13 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page14 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page15 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page16 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page17 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page18 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page19 implements TwentyPages { public function title(): string { return 'literal'; } }
final class Page20 implements TwentyPages { public function title(): string { return 'literal'; } }

// None of the above implements this one
interface OtherPage { public function title(): string; }
final class CleanPage implements OtherPage { public function title(): string { return 'literal'; } }

function show(SevenPages $seven, EightPages $eight, NinePages $nine, TwentyPages $twenty, OtherPage $other): void
{
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ page.title|raw }}', ['page' => $seven]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ page.title|raw }}', ['page' => $eight]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ page.title|raw }}', ['page' => $nine]);
    // error: TaintedHtml, TaintedTextWithQuotes
    echo twig()->render('{{ page.title|raw }}', ['page' => $twenty]);
    echo twig()->render('{{ page.title|raw }}', ['page' => $other]);
}
