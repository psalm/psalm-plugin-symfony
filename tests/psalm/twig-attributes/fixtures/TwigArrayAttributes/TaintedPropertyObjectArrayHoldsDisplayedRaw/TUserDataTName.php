<?php // A tainted property of an object an array holds is displayed with only the raw filter, whatever the type and the key | ['t[]' => $user] | data['t[]'].name

namespace TwigArrayAttributes\TaintedPropertyObjectArrayHoldsDisplayedRaw\TUserDataTName;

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
echo twig()->render('TwigArrayAttributes/TaintedPropertyObjectArrayHoldsDisplayedRaw/TUserDataTName/index.html.twig', ['data' => ['t[]' => $user]]);
