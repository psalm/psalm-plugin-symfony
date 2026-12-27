<?php // An object of a union of classes may be of any of them, however many there are

namespace UnknownClasses\UnionIsEachOfItsClasses;

final class User { public string $name = ''; }
$user = new User();
$user->name = untrusted();

final class Page1 { public string $name = ''; }
final class Page2 { public string $name = ''; }
final class Page3 { public string $name = ''; }
final class Page4 { public string $name = ''; }
final class Page5 { public string $name = ''; }
final class Page6 { public string $name = ''; }
final class Page7 { public string $name = ''; }
final class Page8 { public string $name = ''; }
final class Page9 { public string $name = ''; }
final class Page10 { public string $name = ''; }
final class Page11 { public string $name = ''; }
final class Page12 { public string $name = ''; }
final class Page13 { public string $name = ''; }
final class Page14 { public string $name = ''; }
final class Page15 { public string $name = ''; }
final class Page16 { public string $name = ''; }
final class Page17 { public string $name = ''; }
final class Page18 { public string $name = ''; }
final class Page19 { public string $name = ''; }
final class Page20 { public string $name = ''; }

/**
 * Unions of 8, 9 and 20 classes: ObjectAttributes::MAX_CALLED_METHODS (8) limits only the methods of a call
 *
 * @psalm-type EightPages = Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8
 * @psalm-type NinePages = EightPages|Page9
 * @psalm-type TwentyPages = NinePages|Page10|Page11|Page12|Page13|Page14|Page15|Page16|Page17|Page18|Page19|Page20
 * @psalm-type OneOfEight = Page1|Page2|Page3|Page4|Page5|Page6|Page7|User
 * @psalm-type OneOfNine = OneOfEight|Page8
 * @psalm-type OneOfTwenty = OneOfNine|Page9|Page10|Page11|Page12|Page13|Page14|Page15|Page16|Page17|Page18|Page19
 */
final class Unions
{
    /** @var OneOfEight */
    public object $oneOfEight;
    /** @var OneOfNine */
    public object $oneOfNine;
    /** @var OneOfTwenty */
    public object $oneOfTwenty;

    /** @var EightPages */
    public object $eightPages;
    /** @var NinePages */
    public object $ninePages;
    /** @var TwentyPages */
    public object $twentyPages;

    public function show(): void
    {
        // The object of a property
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ unions.oneOfEight.name|raw }}', ['unions' => $this]);
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ unions.oneOfNine.name|raw }}', ['unions' => $this]);
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ unions.oneOfTwenty.name|raw }}', ['unions' => $this]);

        // Of a variable
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ page.name|raw }}', ['page' => $this->oneOfEight]);
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ page.name|raw }}', ['page' => $this->oneOfNine]);
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ page.name|raw }}', ['page' => $this->oneOfTwenty]);

        // Under a key of an array
        // error: TaintedHtml, TaintedTextWithQuotes
        echo twig()->render('{{ data.item.name|raw }}', ['data' => ['item' => $this->oneOfNine]]);

        // The same without the user in the union
        echo twig()->render('{{ unions.eightPages.name|raw }}', ['unions' => $this]);
        echo twig()->render('{{ unions.ninePages.name|raw }}', ['unions' => $this]);
        echo twig()->render('{{ unions.twentyPages.name|raw }}', ['unions' => $this]);
        echo twig()->render('{{ page.name|raw }}', ['page' => $this->eightPages]);
        echo twig()->render('{{ page.name|raw }}', ['page' => $this->ninePages]);
        echo twig()->render('{{ page.name|raw }}', ['page' => $this->twentyPages]);
        echo twig()->render('{{ data.item.name|raw }}', ['data' => ['item' => $this->ninePages]]);
    }
}
