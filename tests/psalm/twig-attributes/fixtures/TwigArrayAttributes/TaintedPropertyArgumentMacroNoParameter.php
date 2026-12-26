<?php // A tainted property of an argument a macro has no parameter for is displayed with only the raw filter

namespace TwigArrayAttributes\TaintedPropertyArgumentMacroNoParameter;

/** @psalm-api */
final class User
{
    public string $name = '';
    public string $id = '';
}

$user = new User();
$user->name = untrusted();

/** @psalm-api */
final class Title { public string $name = ''; }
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
echo twig()->render('TwigArrayAttributes/TaintedPropertyArgumentMacroNoParameter/TitleUserVarargs0Name/index.html.twig', ['user' => $user, 'title' => new Title()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyArgumentMacroNoParameter/TitleTitleUserVarargs1Name/index.html.twig', ['user' => $user, 'title' => new Title()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyArgumentMacroNoParameter/TitleTitleUserVarargsFirstName/index.html.twig', ['user' => $user, 'title' => new Title()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyArgumentMacroNoParameter/TitleExtraUserVarargsExtraName/index.html.twig', ['user' => $user, 'title' => new Title()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyArgumentMacroNoParameter/TitleUserVarargs0Name2/index.html.twig', ['user' => $user, 'title' => new Title()]);
// error: TaintedHtml, TaintedTextWithQuotes
echo twig()->render('TwigArrayAttributes/TaintedPropertyArgumentMacroNoParameter/UserTitleFirstName/index.html.twig', ['user' => $user, 'title' => new Title()]);
