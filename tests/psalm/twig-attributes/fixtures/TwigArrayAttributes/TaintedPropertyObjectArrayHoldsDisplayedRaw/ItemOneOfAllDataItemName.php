<?php // A tainted property of an object an array holds is displayed with only the raw filter, whatever the type and the key | ['item' => oneOfAll()] | data.item.name

namespace TwigArrayAttributes\TaintedPropertyObjectArrayHoldsDisplayedRaw\ItemOneOfAllDataItemName;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class C1 { public string $name = ''; }
/** @psalm-api */
final class C2 { public string $name = ''; }
/** @psalm-api */
final class C3 { public string $name = ''; }
/** @psalm-api */
final class C4 { public string $name = ''; }
/** @psalm-api */
final class C5 { public string $name = ''; }
/** @psalm-api */
final class C6 { public string $name = ''; }
/** @psalm-api */
final class C7 { public string $name = ''; }
/** @psalm-api */
final class C8 { public string $name = ''; }
/** @psalm-api */
final class C9 { public string $name = ''; }
/** @psalm-api */
class Node
{
    public string $name = '';
    /** @return array{self: static} */
    public function shape(): array { return ['self' => $this]; }
}
/** @psalm-api */
final class Leaf extends Node { public string $title = ''; }
$leaf = new Leaf();
$leaf->title = untrusted();
/** @psalm-suppress InvalidReturnType */
function oneOfAll(): C1|C2|C3|C4|C5|C6|C7|C8|C9|User {}
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectArrayHoldsDisplayedRaw/ItemOneOfAllDataItemName/index.html.twig', ['data' => ['item' => oneOfAll()]]);
