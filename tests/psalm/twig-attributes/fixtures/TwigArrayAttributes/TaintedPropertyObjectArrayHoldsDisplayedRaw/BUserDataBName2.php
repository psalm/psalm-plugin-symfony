<?php // A tainted property of an object an array holds is displayed with only the raw filter, whatever the type and the key | ['a#b' => $user] | data['a#b'].name

namespace TwigArrayAttributes\TaintedPropertyObjectArrayHoldsDisplayedRaw\BUserDataBName2;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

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
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectArrayHoldsDisplayedRaw/BUserDataBName2/index.html.twig', ['data' => ['a#b' => $user]]);
