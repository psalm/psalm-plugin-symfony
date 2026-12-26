<?php // A tainted property of one of many known classes is displayed with only the raw filter

namespace TwigUnknownObjects\TaintedPropertyManyKnownClassesDisplayedRaw;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-suppress MissingReturnType, InvalidReturnType, MixedReturnStatement */
function unknown(): mixed { return rand(0, 1) === 1 ? new User() : null; }
function anObject(): object { return new User(); }
/** @psalm-suppress MissingReturnType */
function undeclared() { return new User(); }

/** @psalm-api */
final class Holder
{
    /** @var mixed */
    public $unknown;
    public ?object $object = null;
    /** @var array<string, mixed> */
    public array $items = [];
    public string $title = '';

    /** @psalm-suppress MissingReturnType */
    public function getUndeclared()
    {
        return new User();
    }

    public function getSelf(): static
    {
        return $this;
    }
}

/** @psalm-api */
final class Bag
{
    private string $value = '';
    public function set(string $value): void { $this->value = $value; }
    public function __get(string $name): string { return $this->value; }
    public function __isset(string $name): bool { return true; }
    public function __call(string $name, array $arguments): string { return $this->value; }
}

/** @psalm-api */
interface Marker {}

final class Page1 { public string $name = 'literal'; }
final class Page2 { public string $name = 'literal'; }
final class Page3 { public string $name = 'literal'; }
final class Page4 { public string $name = 'literal'; }
final class Page5 { public string $name = 'literal'; }
final class Page6 { public string $name = 'literal'; }
final class Page7 { public string $name = 'literal'; }
final class Page8 { public string $name = 'literal'; }
final class Page9 { public string $name = 'literal'; }
final class Page10 { public string $name = 'literal'; }
final class Page11 { public string $name = 'literal'; }
final class Page12 { public string $name = 'literal'; }
final class Page13 { public string $name = 'literal'; }
final class Page14 { public string $name = 'literal'; }
final class Page15 { public string $name = 'literal'; }
final class Page16 { public string $name = 'literal'; }
final class Page17 { public string $name = 'literal'; }
final class Page18 { public string $name = 'literal'; }
final class Page19 { public string $name = 'literal'; }
final class Page20 { public string $name = 'literal'; }

/** @psalm-api */
final class Pages
{
    /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8 */
    public object $eight;
    /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8|Page9 */
    public object $nine;
    /** @var Page1|Page2|Page3|Page4|Page5|Page6|Page7|Page8|Page9|Page10|Page11|Page12|Page13|Page14|Page15|Page16|Page17|Page18|Page19|Page20 */
    public object $twenty;
    public Page1 $first;

    public function __construct()
    {
        $this->eight = $this->nine = $this->twenty = $this->first = new Page1();
    }
}

$page = new Page8();
$page->name = untrusted();
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigUnknownObjects/TaintedPropertyManyKnownClassesDisplayedRaw/PagesEight/index.html.twig', ['pages' => new Pages(), 'first' => new Page1()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigUnknownObjects/TaintedPropertyManyKnownClassesDisplayedRaw/PagesNine/index.html.twig', ['pages' => new Pages(), 'first' => new Page1()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigUnknownObjects/TaintedPropertyManyKnownClassesDisplayedRaw/PagesTwenty/index.html.twig', ['pages' => new Pages(), 'first' => new Page1()]);
